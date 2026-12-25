<?php

namespace App\Http\Controllers\Api;

use App\Chat\ChatService;
use App\Chat\ConversationData;
use App\Chat\MessageData;
use App\Enums\ModelPurpose;
use App\Enums\ProtectionLevel;
use App\Gateway\Gateway;
use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use App\Models\Assistant;
use App\Models\Conversation;
use App\Models\KnowledgeCollection;
use App\Models\Message;
use App\Support\Links;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Eigene Unterhaltungen (AI-F-02 bis AI-F-05). Fremde Unterhaltungen gibt es für niemanden, auch nicht für die Administration. */
class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = Conversation::query()->where('user_id', $user->id);
        $search = mb_strtolower(trim((string) $request->query('q', '')));
        if ($search !== '') {
            $query->whereKey($this->matching($user->id, $search));
        }

        return response()->json(CursorPagination::paginate($query, $request, ['last_activity_at'], '-last_activity_at', fn (Conversation $c): array => ConversationData::summary($c)))
            ->withHeaders(ETag::privateHeaders());
    }

    public function store(Request $request, ChatService $chat, Gateway $gateway): JsonResponse
    {
        Gate::authorize('conversations.write');
        $user = $this->user($request);
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'protection_level' => ['nullable', Rule::enum(ProtectionLevel::class)],
            'model_id' => ['nullable', 'uuid'],
            'model_purpose' => ['nullable', Rule::enum(ModelPurpose::class), 'prohibits:model_id'],
            'assistant_id' => ['nullable', 'uuid'],
            'collection_ids' => ['array', 'max:10'],
            'collection_ids.*' => ['uuid'],
            'web_search' => ['boolean'],
        ]);
        $assistant = isset($data['assistant_id']) ? Assistant::query()->visibleTo($user)->whereKey($data['assistant_id'])->first() : null;
        if (isset($data['assistant_id']) && $assistant === null) {
            throw new ProblemException(422, 'assistant_unavailable', 'Dieser Assistent ist nicht verfügbar.');
        }
        $assistantModel = $assistant?->model_id !== null ? $gateway->chatModel($assistant->model_id) : null;
        if ($assistantModel !== null && ! $gateway->permits($user, $assistantModel)) {
            throw new ProblemException(422, 'model_not_permitted', "Der Assistent verwendet das Modell «{$assistantModel->name}». Es ist nur für bestimmte Gruppen freigegeben.");
        }
        $level = isset($data['protection_level']) ? ProtectionLevel::from($data['protection_level']) : self::defaultLevel($assistant);
        $conversation = DB::transaction(function () use ($request, $user, $data, $assistant, $level, $chat): Conversation {
            $conversation = new Conversation([
                'user_id' => $user->id, 'title' => trim((string) ($data['title'] ?? '')), 'assistant_id' => $assistant?->id,
                'protection_level' => $level, 'is_pinned' => false, 'last_activity_at' => now(),
                'web_search' => $level === ProtectionLevel::Public && ($data['web_search'] ?? $assistant->web_search ?? false) && $user->can('web_search.use'),
            ]);
            $conversation->model_id = $this->modelId($request, $data['model_id'] ?? null);
            $conversation->model_purpose = self::purpose($data['model_purpose'] ?? null);
            $conversation->save();
            Links::sync($conversation->collections(), $this->collectionIds($request, $data['collection_ids'] ?? []));
            $chat->assertLevel($user, $conversation->refresh());

            return $conversation;
        });

        return ETag::withModel(response()->json(['data' => ConversationData::detail($conversation)], 201), $conversation);
    }

    public function show(Request $request, string $conversation): JsonResponse
    {
        $conversation = $this->own($request, $conversation);

        return ETag::withModel(response()->json(['data' => ConversationData::detail($conversation)]), $conversation);
    }

    public function update(Request $request, string $conversation, ChatService $chat): JsonResponse
    {
        $user = $this->user($request);
        $conversation = $this->own($request, $conversation);
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'is_pinned' => ['sometimes', 'boolean'],
            'protection_level' => ['sometimes', Rule::enum(ProtectionLevel::class)],
            'model_id' => ['sometimes', 'nullable', 'uuid'],
            'model_purpose' => ['sometimes', 'nullable', Rule::enum(ModelPurpose::class), 'prohibits:model_id'],
            'collection_ids' => ['sometimes', 'array', 'max:10'],
            'collection_ids.*' => ['uuid'],
            'web_search' => ['sometimes', 'boolean'],
        ]);
        DB::transaction(function () use ($request, $user, $conversation, $data, $chat): void {
            if (isset($data['title'])) {
                $conversation->title = trim($data['title']);
            }
            if (isset($data['is_pinned'])) {
                if ($data['is_pinned'] && $conversation->transcription_id !== null) {
                    throw new ProblemException(422, 'transcription_not_pinnable', 'Unterhaltungen aus einer Transkription lassen sich nicht anheften, damit die Löschfrist gilt.');
                }
                $conversation->is_pinned = (bool) $data['is_pinned'];
            }
            if (isset($data['protection_level'])) {
                $level = ProtectionLevel::from($data['protection_level']);
                // Senken hiesse, Inhalte der höheren Stufe an tiefer eingestufte Orte zu senden
                if (! $level->allows($conversation->protection_level) && ($conversation->transcription_id !== null || $conversation->messages()->exists())) {
                    throw new ProblemException(422, 'level_cannot_be_lowered', 'Die Schutzstufe lässt sich in einer begonnenen Unterhaltung nur erhöhen. Beginnen Sie für eine tiefere Stufe eine neue Unterhaltung.');
                }
                $conversation->protection_level = $level;
                $conversation->web_search = $conversation->web_search && $level === ProtectionLevel::Public;
            }
            if (array_key_exists('model_id', $data)) {
                $conversation->model_id = $this->modelId($request, $data['model_id']);
                $conversation->model_purpose = null;
            }
            if (array_key_exists('model_purpose', $data)) {
                $conversation->model_purpose = self::purpose($data['model_purpose']);
                $conversation->model_id = $conversation->model_purpose !== null ? null : $conversation->model_id;
            }
            if (isset($data['web_search'])) {
                if ($data['web_search'] && $conversation->protection_level !== ProtectionLevel::Public) {
                    throw new ProblemException(422, 'web_search_not_allowed', 'Die Websuche gibt es nur bei der Schutzstufe «öffentlich».');
                }
                if ($data['web_search']) {
                    Gate::authorize('web_search.use');
                }
                $conversation->web_search = (bool) $data['web_search'];
            }
            $conversation->save();
            if (isset($data['collection_ids'])) {
                Links::sync($conversation->collections(), $this->collectionIds($request, $data['collection_ids']));
            }
            if (isset($data['protection_level']) || isset($data['collection_ids'])) {
                $chat->assertLevel($user, $conversation->refresh());
            }
        });

        return ETag::withModel(response()->json(['data' => ConversationData::detail($conversation->refresh())]), $conversation);
    }

    public function destroy(Request $request, string $conversation): Response
    {
        $this->own($request, $conversation)->delete();

        return response()->noContent();
    }

    public function messages(Request $request, string $conversation): JsonResponse
    {
        $conversation = $this->own($request, $conversation);
        $query = Message::query()->with(['attachments', 'sources'])->where('conversation_id', $conversation->id);

        return response()->json(CursorPagination::paginate($query, $request, ['position'], 'position', fn (Message $m): array => MessageData::from($m)))
            ->withHeaders(ETag::privateHeaders());
    }

    /** Eigene Unterhaltung oder 404; fremde sind nicht von unbekannten zu unterscheiden. */
    private function own(Request $request, string $id): Conversation
    {
        return Conversation::query()->where('user_id', $this->user($request)->id)->findOrFail($id);
    }

    /**
     * Suche im Titel und Inhalt (AI-F-02): Beides liegt verschlüsselt, deshalb wird im Speicher verglichen, nur über die
     * eigenen Unterhaltungen.
     *
     * @return list<string>
     */
    private function matching(string $userId, string $search): array
    {
        $ids = [];
        foreach (Conversation::query()->where('user_id', $userId)->select(['id', 'title'])->lazyById(200) as $conversation) {
            if (str_contains(mb_strtolower($conversation->title), $search)) {
                $ids[$conversation->id] = true;
            }
        }
        $messages = Message::query()->select(['id', 'conversation_id', 'content'])
            ->whereIn('conversation_id', Conversation::query()->where('user_id', $userId)->select('id'));
        foreach ($messages->lazyById(200) as $message) {
            if (! isset($ids[$message->conversation_id]) && str_contains(mb_strtolower($message->content), $search)) {
                $ids[$message->conversation_id] = true;
            }
        }

        return array_map(strval(...), array_keys($ids));
    }

    private static function defaultLevel(?Assistant $assistant): ProtectionLevel
    {
        $default = AiSetting::current()->default_protection_level;

        return $assistant->protection_level ?? $default;
    }

    private static function purpose(?string $value): ?ModelPurpose
    {
        if ($value === null) {
            return null;
        }
        Gate::authorize('models.choose');

        return ModelPurpose::from($value);
    }

    private function modelId(Request $request, ?string $id): ?string
    {
        if ($id === null) {
            return null;
        }
        Gate::authorize('models.choose');
        $gateway = app(Gateway::class);
        $model = $gateway->chatModel($id);
        if ($model === null || ! $model->is_enabled) {
            throw new ProblemException(422, 'model_unavailable', 'Dieses Modell ist nicht verfügbar.');
        }
        if (! $gateway->permits($this->user($request), $model)) {
            throw new ProblemException(422, 'model_not_permitted', "Das Modell «{$model->name}» ist nur für bestimmte Gruppen freigegeben.");
        }

        return $id;
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    private function collectionIds(Request $request, array $ids): array
    {
        $visible = KnowledgeCollection::query()->visibleTo($this->user($request))->whereKey($ids)->pluck('id')->all();
        if (count($visible) !== count(array_unique($ids))) {
            throw new ProblemException(422, 'collection_unavailable', 'Eine Wissenssammlung ist nicht verfügbar.');
        }

        return array_values($visible);
    }
}

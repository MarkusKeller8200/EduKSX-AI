<?php

namespace App\Http\Controllers;

use App\Enums\ProtectionLevel;
use App\Gateway\Gateway;
use App\Models\Assistant;
use App\Models\KnowledgeCollection;
use App\Models\LanguageModel;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Links;
use App\Support\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Assistenten (AI-F-10) mit Export und Import als JSON «eduksx-ai-assistant/1» (AI-F-11). */
class AssistantController extends Controller
{
    private const FORMAT = 'eduksx-ai-assistant/1';

    public function index(Request $request, Gateway $gateway): Response
    {
        $user = $this->user($request);
        $favorites = DB::table('favorites')->where('user_id', $user->id)->pluck('assistant_id')->all();

        return Inertia::render('assistenten/index', [
            'assistants' => Assistant::query()->with(['owner', 'model.groups'])->visibleTo($user)->orderBy('name')->get()->map(fn (Assistant $a): array => [
                'id' => $a->id, 'name' => $a->name, 'symbol' => $a->symbol, 'description' => $a->description, 'protection_level' => $a->protection_level->value,
                'sharing_scope' => $a->sharing_scope, 'owner' => $a->owner->name, 'mine' => $a->owner_id === $user->id,
                'favorite' => in_array($a->id, $favorites, true), 'editable' => $a->isEditableBy($user) && $user->can('assistants.write'),
                'locked' => $a->model !== null && ! $gateway->permits($user, $a->model) ? "Verwendet das Modell «{$a->model->name}». ".Gateway::NOT_PERMITTED : null,
            ])->all(),
        ]);
    }

    public function create(Request $request, Gateway $gateway): Response
    {
        Gate::authorize('assistants.write');

        return $this->form($request, $gateway, null);
    }

    public function edit(Request $request, Gateway $gateway, string $assistant): Response
    {
        return $this->form($request, $gateway, $this->editable($request, $assistant));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('assistants.write');
        $assistant = new Assistant(['owner_id' => $this->user($request)->id]);
        $this->save($request, $assistant);

        return redirect('/assistenten')->with('status', "Der Assistent «{$assistant->name}» ist erstellt.");
    }

    public function update(Request $request, string $assistant): RedirectResponse
    {
        $assistant = $this->editable($request, $assistant);
        $assistant->assertLockVersion($request->input('lock_version'));
        $this->save($request, $assistant);

        return redirect('/assistenten')->with('status', "Der Assistent «{$assistant->name}» ist gespeichert.");
    }

    public function destroy(Request $request, string $assistant): RedirectResponse
    {
        $assistant = $this->editable($request, $assistant);
        $assistant->delete();

        return redirect('/assistenten')->with('status', "Der Assistent «{$assistant->name}» ist gelöscht. Unterhaltungen damit bleiben erhalten.");
    }

    public function export(Request $request, string $assistant): JsonResponse
    {
        $assistant = Assistant::query()->with('model')->visibleTo($this->user($request))->findOrFail($assistant);

        // ohne Wissen und Freigabe: Beides gehört zur Organisation
        return response()->json([
            'format' => self::FORMAT, 'name' => $assistant->name, 'symbol' => $assistant->symbol, 'description' => $assistant->description,
            'instructions' => $assistant->instructions, 'model' => $assistant->model?->model_identifier, 'protection_level' => $assistant->protection_level->value,
            'web_search' => $assistant->web_search, 'starters' => $assistant->starters,
        ], 200, ['Content-Disposition' => 'attachment; filename="assistent.json"'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function import(Request $request, Gateway $gateway): RedirectResponse
    {
        Gate::authorize('assistants.write');
        $request->validate(['file' => ['required', 'file', 'max:64']]);
        $data = json_decode((string) $request->file('file')->getContent(), true);
        if (! is_array($data) || ($data['format'] ?? null) !== self::FORMAT) {
            throw ValidationException::withMessages(['file' => 'Das ist keine Assistenten-Datei im Format «'.self::FORMAT.'».']);
        }
        $validator = Validator::make($data, self::rules());
        if ($validator->fails()) {
            throw ValidationException::withMessages(['file' => 'Die Datei enthält ungültige Angaben: '.$validator->errors()->first()]);
        }
        $values = $validator->validated();
        $level = ProtectionLevel::from($values['protection_level']);
        $this->assertConfidential($request, $level);
        $user = $this->user($request);
        $model = is_string($data['model'] ?? null) ? LanguageModel::query()->where('purpose', 'chat')->where('model_identifier', $data['model'])->first() : null;
        $assistant = Assistant::query()->create([
            'owner_id' => $user->id, 'name' => $values['name'], 'symbol' => $values['symbol'] ?? null, 'description' => $values['description'] ?? null,
            'instructions' => $values['instructions'] ?? null, 'protection_level' => $level, 'web_search' => ($values['web_search'] ?? false) && $level === ProtectionLevel::Public,
            'starters' => array_values(array_filter($values['starters'] ?? [])), 'sharing_scope' => 'private',
            'model_id' => $model !== null && $gateway->permits($user, $model) ? $model->id : null,
        ]);

        return redirect("/assistenten/{$assistant->id}/bearbeiten")->with('status', 'Der Assistent ist importiert und nur für Sie sichtbar. Bitte prüfen Sie die Anweisungen.');
    }

    /** @return array<string, mixed> */
    private static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'symbol' => ['nullable', 'string', 'max:2'],
            'description' => ['nullable', 'string', 'max:300'],
            'instructions' => ['nullable', 'string', 'max:4000'],
            'protection_level' => ['required', Rule::enum(ProtectionLevel::class)],
            'web_search' => ['boolean'],
            'starters' => ['array', 'max:6'],
            'starters.*' => ['nullable', 'string', 'max:200'],
        ];
    }

    private function form(Request $request, Gateway $gateway, ?Assistant $assistant): Response
    {
        $user = $this->user($request);

        return Inertia::render('assistenten/bearbeiten', [
            'assistant' => $assistant !== null ? [
                'id' => $assistant->id, 'name' => $assistant->name, 'symbol' => $assistant->symbol, 'description' => $assistant->description, 'instructions' => $assistant->instructions,
                'model_id' => $assistant->model_id, 'protection_level' => $assistant->protection_level->value, 'web_search' => $assistant->web_search, 'starters' => $assistant->starters,
                'sharing_scope' => $assistant->sharing_scope, 'collection_ids' => $assistant->collections()->allRelatedIds()->all(), 'group_ids' => $assistant->groups()->allRelatedIds()->all(), 'lock_version' => $assistant->lock_version,
            ] : null,
            'models' => $gateway->choices($user),
            'collections' => KnowledgeCollection::query()->visibleTo($user)->orderBy('name')->get()->map(fn (KnowledgeCollection $c): array => ['id' => $c->id, 'name' => $c->name, 'protection_level' => $c->protection_level->value])->all(),
            'groups' => self::groupChoices($user, 'assistants.share'),
            'mayShare' => $user->can('assistants.share'),
        ]);
    }

    private function save(Request $request, Assistant $assistant): void
    {
        $user = $this->user($request);
        $data = $request->validate(self::rules() + [
            'model_id' => ['nullable', 'uuid', Rule::exists('models', 'id')->where('organization_id', $assistant->organization_id ?? Organization::id())->where('purpose', 'chat')],
            'collection_ids' => ['array', 'max:10'], 'collection_ids.*' => ['uuid'],
            'sharing_scope' => ['required', 'in:private,groups,organization'],
            'group_ids' => ['array', 'required_if:sharing_scope,groups'], 'group_ids.*' => ['uuid'],
        ], ['group_ids.required_if' => 'Wählen Sie mindestens eine Gruppe.']);
        $level = ProtectionLevel::from($data['protection_level']);
        $this->assertConfidential($request, $level);
        $groups = self::groupsToShare($request, $assistant, $data, 'assistants.share');
        if (($data['web_search'] ?? false) && $level !== ProtectionLevel::Public) {
            throw ValidationException::withMessages(['web_search' => 'Die Websuche gibt es nur bei der Schutzstufe «öffentlich».']);
        }
        $collections = KnowledgeCollection::query()->visibleTo($user)->whereKey($data['collection_ids'] ?? [])->with('groups')->get();
        foreach ($collections as $collection) {
            if (! $level->allows($collection->protection_level)) {
                throw ValidationException::withMessages(['collection_ids' => "Die Sammlung «{$collection->name}» braucht mindestens die Schutzstufe «{$collection->protection_level->label()}»."]);
            }
            $covered = match ($data['sharing_scope']) {
                'private' => true,
                'organization' => $collection->sharing_scope === 'organization',
                default => $collection->sharing_scope === 'organization' || ($collection->sharing_scope === 'groups' && array_diff($groups, $collection->groups->modelKeys()) === []),
            };
            if (! $covered) {
                throw ValidationException::withMessages(['collection_ids' => "Die Sammlung «{$collection->name}» ist nicht für alle freigegeben, die den Assistenten sehen. Geben Sie zuerst die Sammlung frei."]);
            }
        }
        $model = isset($data['model_id']) ? app(Gateway::class)->chatModel($data['model_id']) : null;
        if ($model !== null && $model->id !== $assistant->model_id && ! app(Gateway::class)->permits($user, $model)) {
            throw ValidationException::withMessages(['model_id' => "Das Modell «{$model->name}» ist nur für bestimmte Gruppen freigegeben."]);
        }
        DB::transaction(function () use ($assistant, $data, $level, $collections, $groups): void {
            $assistant->fill([
                'name' => $data['name'], 'symbol' => $data['symbol'] ?? null, 'description' => $data['description'] ?? null, 'instructions' => $data['instructions'] ?? null,
                'model_id' => $data['model_id'] ?? null, 'protection_level' => $level, 'web_search' => (bool) ($data['web_search'] ?? false),
                'starters' => array_values(array_filter($data['starters'] ?? [])), 'sharing_scope' => $data['sharing_scope'],
            ])->save();
            Links::sync($assistant->collections(), array_values($collections->modelKeys()));
            Links::shareWith($assistant, $groups);
        });
    }

    private function assertConfidential(Request $request, ProtectionLevel $level): void
    {
        if ($level->needsConfidentialRight() && ! $this->user($request)->can('confidential_data.process')) {
            throw ValidationException::withMessages(['protection_level' => 'Ihre Rolle darf keine vertraulichen Daten verarbeiten.']);
        }
    }

    private function editable(Request $request, string $id): Assistant
    {
        Gate::authorize('assistants.write');
        $user = $this->user($request);
        $assistant = Assistant::query()->visibleTo($user)->findOrFail($id);
        abort_unless($assistant->isEditableBy($user), 403);

        return $assistant;
    }

    /** @return list<array{id: string, name: string}> */
    public static function groupChoices(User $user, string $ability): array
    {
        return $user->can($ability) ? array_values(UserGroup::query()->orderBy('name')->get()->map(fn (UserGroup $g): array => ['id' => $g->id, 'name' => $g->name])->all()) : [];
    }

    /**
     * Gruppen der Freigabe. Ohne das Recht zum Freigeben bleibt eine bestehende Freigabe, wie sie ist, oder fällt weg.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public static function groupsToShare(Request $request, Assistant|KnowledgeCollection $item, array $data, string $ability): array
    {
        if ($data['sharing_scope'] !== 'private' && ! Gate::forUser($request->user())->allows($ability)) {
            abort_unless($item->exists && $item->sharing_scope === $data['sharing_scope'], 403);

            return array_values($item->groups()->pluck('user_groups.id')->all());
        }

        return $data['sharing_scope'] === 'groups' ? array_values(UserGroup::query()->whereKey($data['group_ids'] ?? [])->pluck('id')->all()) : [];
    }
}

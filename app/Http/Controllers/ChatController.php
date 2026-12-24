<?php

namespace App\Http\Controllers;

use App\Chat\ConversationData;
use App\Chat\MessageData;
use App\Enums\ProtectionLevel;
use App\Gateway\Gateway;
use App\Knowledge\TextExtractor;
use App\Models\AiSetting;
use App\Models\Assistant;
use App\Models\Conversation;
use App\Models\KnowledgeCollection;
use App\Models\Message;
use App\Models\Tool;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Seite «Chat». Unterhaltungen lädt und ändert sie über die API. */
class ChatController extends Controller
{
    public function __invoke(Request $request, Gateway $gateway, ?string $conversation = null): Response
    {
        $user = $this->user($request);
        abort_unless($user->can('conversations.write'), 403);
        $settings = AiSetting::current();
        $current = $conversation !== null ? Conversation::query()->with('assistant')->where('user_id', $user->id)->findOrFail($conversation) : null;
        $assistantId = $request->query('assistent');
        $assistant = $current === null && is_string($assistantId) && preg_match('/^[0-9a-f-]{36}$/i', $assistantId) === 1
            ? Assistant::query()->visibleTo($user)->find($assistantId) : $current?->assistant;

        return Inertia::render('chat', [
            'conversations' => Conversation::query()->where('user_id', $user->id)->orderByDesc('last_activity_at')->limit(200)->get()->map(fn (Conversation $c): array => ConversationData::summary($c))->all(),
            'conversation' => $current !== null ? ConversationData::detail($current) : null,
            'messages' => $current !== null
                ? $current->messages()->with(['attachments', 'sources'])->get()->map(fn (Message $m): array => MessageData::from($m))->values()->all() : [],
            'assistant' => $assistant !== null ? [
                'id' => $assistant->id, 'name' => $assistant->name, 'symbol' => $assistant->symbol, 'description' => $assistant->description,
                'starters' => $assistant->starters, 'protection_level' => $assistant->protection_level->value, 'model_id' => $assistant->model_id, 'web_search' => $assistant->web_search,
            ] : null,
            'models' => $gateway->choices($user),
            'defaultModels' => array_reduce(ProtectionLevel::cases(), fn (array $all, ProtectionLevel $l): array => $all + [$l->value => $gateway->modelFor(null, $l)?->id], []),
            'collections' => KnowledgeCollection::query()->visibleTo($user)->orderBy('name')->get()
                ->map(fn (KnowledgeCollection $c): array => ['id' => $c->id, 'name' => $c->name, 'protection_level' => $c->protection_level->value])->all(),
            'defaultLevel' => $settings->default_protection_level->value,
            'showErrorNotice' => $settings->show_error_notice,
            'retentionDays' => $settings->retention_days,
            'webSearch' => $user->can('web_search.use') && Tool::query()->where('tool_kind', 'web_search')->where('is_enabled', true)->exists(),
            'limits' => ['characters' => config('ai.limits.message_characters'), 'attachments' => config('ai.limits.attachments_per_message'), 'bytes' => config('ai.limits.attachment_bytes'), 'images' => TextExtractor::IMAGES],
        ]);
    }
}

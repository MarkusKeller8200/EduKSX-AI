<?php

namespace App\Chat;

use App\Access\AccountRestrictions;
use App\Models\Conversation;

/** Unterhaltung für die API und die Oberfläche. */
final class ConversationData
{
    /** @return array<string, mixed> */
    public static function summary(Conversation $conversation): array
    {
        return [
            'id' => $conversation->id,
            'title' => $conversation->title !== '' ? $conversation->title : 'Neue Unterhaltung',
            'protection_level' => $conversation->protection_level->value,
            'is_pinned' => $conversation->is_pinned,
            'is_pinnable' => $conversation->transcription_id === null,
            'pinned_until' => $conversation->is_pinned && ! AccountRestrictions::isRestricted($conversation->user_id) ? $conversation->last_activity_at->addDays(Conversation::PINNED_DAYS)->toIso8601ZuluString() : null,
            'last_activity_at' => $conversation->last_activity_at->toIso8601ZuluString(),
        ];
    }

    /** @return array<string, mixed> */
    public static function detail(Conversation $conversation): array
    {
        $assistant = $conversation->assistant;

        return self::summary($conversation) + [
            'model_id' => $conversation->model_id,
            'model_purpose' => $conversation->model_purpose?->value,
            'assistant' => $assistant !== null ? ['id' => $assistant->id, 'name' => $assistant->name, 'symbol' => $assistant->symbol, 'protection_level' => $assistant->protection_level->value] : null,
            'transcription' => $conversation->transcription !== null ? ['id' => $conversation->transcription->id, 'title' => $conversation->transcription->title, 'has_text' => $conversation->transcription->content !== null] : null,
            'collection_ids' => $conversation->collections()->allRelatedIds()->values()->all(),
            'web_search' => $conversation->web_search,
            'has_messages' => $conversation->messages()->exists(),
            'lock_version' => $conversation->lock_version,
        ];
    }
}

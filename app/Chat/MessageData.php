<?php

namespace App\Chat;

use App\Models\InferenceEndpoint;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\MessageSource;

/** Nachricht für die API und die Oberfläche. */
final class MessageData
{
    /** @return array<string, mixed> */
    public static function from(Message $message): array
    {
        return [
            'id' => $message->id,
            'position' => $message->position,
            'role' => $message->author_role,
            'content' => $message->content,
            'created_at' => $message->created_at->toIso8601ZuluString(),
            'model' => $message->model_label,
            'endpoint' => $message->endpoint_label !== null ? ['label' => $message->endpoint_label, 'place' => InferenceEndpoint::place($message->endpoint_kind)] : null,
            'tools_used' => $message->tools_used ?? [],
            'finish_reason' => $message->finish_reason,
            'feedback' => $message->feedback !== null ? ['value' => $message->feedback, 'reason' => $message->feedback_reason, 'comment' => $message->feedback_comment] : null,
            'attachments' => $message->attachments->map(fn (MessageAttachment $a): array => self::attachment($a))->values()->all(),
            'sources' => $message->sources->map(fn (MessageSource $s): array => ChatService::source($s->position, $s->title, $s->location_label, $s->url))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function attachment(MessageAttachment $attachment): array
    {
        return [
            'id' => $attachment->id, 'file_name' => $attachment->file_name, 'mime_type' => $attachment->mime_type,
            'size_bytes' => $attachment->size_bytes, 'has_text' => $attachment->isImage() || (string) $attachment->extracted_text !== '',
        ];
    }
}

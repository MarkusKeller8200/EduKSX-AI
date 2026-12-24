<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Nachricht: Frage oder Antwort.
 *
 * @property string $id
 * @property string $conversation_id
 * @property int $position
 * @property string $author_role
 * @property string $content
 * @property string|null $model_id
 * @property string|null $model_label
 * @property string|null $inference_endpoint_id
 * @property string|null $endpoint_label
 * @property string|null $endpoint_kind
 * @property list<string> $tools_used
 * @property int|null $input_tokens
 * @property int|null $output_tokens
 * @property int|null $duration_ms
 * @property string|null $finish_reason
 * @property string|null $feedback
 * @property string|null $feedback_reason
 * @property string|null $feedback_comment
 * @property Carbon $created_at
 * @property Conversation $conversation
 */
class Message extends Model
{
    use BelongsToOrganization, HasUuids;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['content' => 'encrypted', 'feedback_comment' => 'encrypted', 'tools_used' => 'array', 'created_at' => 'datetime', 'position' => 'integer'];
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** @return HasMany<MessageAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class);
    }

    /** @return HasMany<MessageSource, $this> */
    public function sources(): HasMany
    {
        return $this->hasMany(MessageSource::class)->orderBy('position');
    }
}

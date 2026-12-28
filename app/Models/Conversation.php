<?php

namespace App\Models;

use App\Enums\ModelPurpose;
use App\Enums\ProtectionLevel;
use App\Models\Concerns\IsMainTable;
use App\Support\EncryptedFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Unterhaltung: persönlich, ohne Änderungshistorie, damit Inhalte nirgends doppelt liegen.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property string $user_id
 * @property string $title
 * @property string|null $model_id
 * @property ModelPurpose|null $model_purpose
 * @property string|null $assistant_id
 * @property string|null $transcription_id
 * @property ProtectionLevel $protection_level
 * @property bool $web_search
 * @property bool $is_pinned
 * @property Carbon $last_activity_at
 * @property Assistant|null $assistant
 * @property LanguageModel|null $model
 * @property Transcription|null $transcription
 * @property User $user
 */
class Conversation extends Model
{
    /** Angeheftete bleiben höchstens ein Jahr nach der letzten Nachricht (Entscheid 28.12.2026). */
    public const PINNED_DAYS = 365;

    use IsMainTable;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['title' => 'encrypted', 'protection_level' => ProtectionLevel::class, 'model_purpose' => ModelPurpose::class, 'web_search' => 'boolean', 'is_pinned' => 'boolean', 'last_activity_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Assistant, $this> */
    public function assistant(): BelongsTo
    {
        return $this->belongsTo(Assistant::class);
    }

    /** @return BelongsTo<LanguageModel, $this> */
    public function model(): BelongsTo
    {
        return $this->belongsTo(LanguageModel::class, 'model_id');
    }

    /** @return BelongsTo<Transcription, $this> Aufnahme, aus der die Unterhaltung entstand */
    public function transcription(): BelongsTo
    {
        return $this->belongsTo(Transcription::class);
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('position');
    }

    /** @return BelongsToMany<KnowledgeCollection, $this> */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(KnowledgeCollection::class, 'conversation_collections')->withPivot(['organization_id', 'created_at', 'created_by_id']);
    }

    protected static function booted(): void
    {
        // Dateien der Anhänge gehen mit (AI-P-08); die Zeilen löscht die Datenbank
        static::deleting(function (self $conversation): void {
            MessageAttachment::query()->whereIn('message_id', $conversation->messages()->reorder()->select('id'))->pluck('storage_key')
                ->each(fn (string $key) => EncryptedFiles::delete($key));
        });
    }
}

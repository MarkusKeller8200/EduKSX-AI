<?php

namespace App\Models;

use App\Enums\ProtectionLevel;
use App\Models\Concerns\IsMainTable;
use App\Support\EncryptedFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Aufnahme und ihr Text (AI-F-23), nur für die Person selbst. Löschen nimmt die Aufnahme, den Text und alle daraus
 * begonnenen Unterhaltungen mit, damit ein Widerruf überall wirkt.
 *
 * @property string $id
 * @property string $organization_id
 * @property int $lock_version
 * @property string $user_id
 * @property string $title
 * @property string $recording_kind
 * @property bool|null $concerns_individuals
 * @property ProtectionLevel $protection_level
 * @property string $status
 * @property string|null $failure_message
 * @property string $mime_type
 * @property int $size_bytes
 * @property string|null $storage_key
 * @property string|null $content
 * @property string|null $model_label
 * @property string|null $inference_endpoint_id
 * @property string $endpoint_label
 * @property Carbon|null $consent_confirmed_at
 * @property string|null $consent_text_version
 * @property Carbon|null $completed_at
 * @property Carbon $created_at
 * @property User $user
 */
class Transcription extends Model
{
    use IsMainTable;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'title' => 'encrypted', 'content' => 'encrypted', 'protection_level' => ProtectionLevel::class, 'concerns_individuals' => 'boolean', 'size_bytes' => 'integer',
            'consent_confirmed_at' => 'datetime', 'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Conversation, $this> */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function isMeeting(): bool
    {
        return $this->recording_kind === 'meeting';
    }

    protected static function booted(): void
    {
        // einzeln, damit die Dateien ihrer Anhänge mitgehen
        static::deleting(fn (self $t) => $t->conversations()->get()->each(fn (Conversation $c) => $c->delete()));
        static::deleted(function (self $t): void {
            if ($t->storage_key !== null) {
                EncryptedFiles::delete($t->storage_key);
            }
        });
    }
}

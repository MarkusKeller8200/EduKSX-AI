<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Support\EncryptedFiles;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Anhang einer Nachricht (AI-F-07).
 *
 * @property string $id
 * @property string $user_id
 * @property string|null $message_id
 * @property string $file_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property string $storage_key
 * @property string|null $extracted_text
 * @property Carbon $created_at
 */
class MessageAttachment extends Model
{
    use BelongsToOrganization, HasUuids;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['file_name' => 'encrypted', 'extracted_text' => 'encrypted', 'size_bytes' => 'integer', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $attachment) => EncryptedFiles::delete($attachment->storage_key));
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\IsMainTable;
use App\Support\EncryptedFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Datei einer Wissenssammlung. Der Name kann Personen nennen und ist darum verschlüsselt.
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property string $knowledge_collection_id
 * @property string $file_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property string $storage_key
 * @property string $content_hash
 * @property string $index_status
 * @property int $chunk_count
 * @property Carbon|null $indexed_at
 * @property KnowledgeCollection $collection
 */
class KnowledgeFile extends Model
{
    use IsMainTable;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['file_name' => 'encrypted', 'indexed_at' => 'datetime', 'size_bytes' => 'integer'];
    }

    /** @return BelongsTo<KnowledgeCollection, $this> */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(KnowledgeCollection::class, 'knowledge_collection_id');
    }

    /** @return HasMany<KnowledgeChunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(KnowledgeChunk::class);
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $file) => EncryptedFiles::delete($file->storage_key));
    }
}

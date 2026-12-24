<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Abschnitt im Suchindex; Text und Vektor (float32, base64) verschlüsselt.
 *
 * @property string $id
 * @property string $knowledge_file_id
 * @property int $position
 * @property string|null $location_label
 * @property string $content
 * @property string|null $embedding_model_id
 * @property string|null $embedding
 * @property KnowledgeFile $file
 */
class KnowledgeChunk extends Model
{
    use BelongsToOrganization, HasUuids;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['content' => 'encrypted', 'embedding' => 'encrypted'];
    }

    /** @return BelongsTo<KnowledgeFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(KnowledgeFile::class, 'knowledge_file_id');
    }
}

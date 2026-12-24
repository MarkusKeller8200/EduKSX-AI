<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Quelle einer Antwort (AI-F-09).
 *
 * @property string $id
 * @property string $message_id
 * @property int $position
 * @property string|null $knowledge_chunk_id
 * @property string $title
 * @property string|null $location_label
 * @property string|null $url
 */
class MessageSource extends Model
{
    use BelongsToOrganization, HasUuids;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['title' => 'encrypted', 'url' => 'encrypted'];
    }
}

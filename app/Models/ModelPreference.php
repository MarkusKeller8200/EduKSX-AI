<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/**
 * Eigener Favorit oder eigenes Standardmodell einer Person (#25).
 *
 * @property string $user_id
 * @property string $model_id
 * @property int|null $favorite_position
 * @property bool $is_default
 */
class ModelPreference extends Model
{
    use BelongsToOrganization;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'favorite_position' => 'integer', 'created_at' => 'datetime'];
    }
}

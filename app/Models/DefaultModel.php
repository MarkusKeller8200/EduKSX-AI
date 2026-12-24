<?php

namespace App\Models;

use App\Enums\ProtectionLevel;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Standardmodell je Schutzstufe (AI-F-16).
 *
 * @property string $id
 * @property ProtectionLevel $protection_level
 * @property string $model_id
 */
class DefaultModel extends Model
{
    use BelongsToOrganization, HasUuids;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['protection_level' => ProtectionLevel::class];
    }
}

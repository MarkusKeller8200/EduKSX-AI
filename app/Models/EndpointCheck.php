<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Prüfung einer Verbindung (AI-F-22).
 *
 * @property string $id
 * @property string $inference_endpoint_id
 * @property Carbon $checked_at
 * @property bool $is_reachable
 * @property int|null $latency_ms
 * @property int|null $gpu_load_percent
 * @property string|null $message
 */
class EndpointCheck extends Model
{
    use BelongsToOrganization, HasUuids;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['checked_at' => 'datetime', 'is_reachable' => 'boolean'];
    }
}

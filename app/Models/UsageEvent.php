<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Metadaten einer Anfrage, nie Inhalte (AI-NF-05).
 *
 * @property int $id
 * @property string $event_id
 * @property string|null $user_id
 * @property Carbon $occurred_at
 * @property string|null $model_id
 * @property string|null $inference_endpoint_id
 * @property string $protection_level
 * @property int $input_tokens
 * @property int $output_tokens
 * @property string $outcome
 * @property bool $personal_data_hint
 */
class UsageEvent extends Model
{
    use BelongsToOrganization;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'personal_data_hint' => 'boolean'];
    }
}

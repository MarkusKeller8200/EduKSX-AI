<?php

namespace App\Models;

use App\Enums\ProtectionLevel;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Metadaten einer Anfrage, nie Inhalte (AI-NF-05).
 *
 * @property int $id
 * @property string $event_id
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

    public static function record(ProtectionLevel $level, string $outcome, ?string $modelId, ?string $endpointId = null, int $input = 0, int $output = 0, ?int $duration = null, bool $hint = false): void
    {
        if (AiSetting::current()->usage_logging === 'off') {
            return;
        }
        self::query()->create([
            'event_id' => (string) Str::uuid7(), 'occurred_at' => now(), 'model_id' => $modelId, 'inference_endpoint_id' => $endpointId,
            'protection_level' => $level->value, 'input_tokens' => $input, 'output_tokens' => $output, 'duration_ms' => $duration,
            'outcome' => $outcome, 'personal_data_hint' => $hint,
        ]);
    }
}

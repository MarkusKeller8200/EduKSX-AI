<?php

namespace App\Models;

use App\Enums\ProtectionLevel;
use App\Models\Concerns\IsMainTable;
use App\Support\Organization;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Model;

/**
 * Einstellungen der Organisation (AI-F-20, AI-F-21).
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property string $display_name
 * @property string|null $postal_address
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $website
 * @property string|null $model_instructions
 * @property int $retention_days
 * @property ProtectionLevel $default_protection_level
 * @property string $usage_logging
 * @property bool $personal_data_check
 * @property bool $show_error_notice
 * @property int|null $usage_limit_tokens
 * @property int $usage_window_hours
 */
class AiSetting extends Model
{
    use IsMainTable, RecordsDataChanges;

    protected $guarded = [];

    protected $table = 'ai_settings';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['default_protection_level' => ProtectionLevel::class, 'personal_data_check' => 'boolean', 'show_error_notice' => 'boolean', 'retention_days' => 'integer', 'usage_limit_tokens' => 'integer', 'usage_window_hours' => 'integer'];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(['organization_id' => Organization::id()], ['display_name' => 'Unsere Schule'])->refresh();
    }
}

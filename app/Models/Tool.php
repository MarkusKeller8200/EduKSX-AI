<?php

namespace App\Models;

use App\Enums\ProtectionLevel;
use App\Models\Concerns\IsMainTable;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Model;

/**
 * Werkzeug: Websuche oder MCP-Anbindung (AI-F-13, AI-F-14).
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property string $name
 * @property string $tool_kind
 * @property string|null $description
 * @property string|null $server_url
 * @property string|null $secret_reference
 * @property ProtectionLevel $max_protection_level
 * @property bool $is_enabled
 */
class Tool extends Model
{
    use IsMainTable, RecordsDataChanges;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['max_protection_level' => ProtectionLevel::class, 'is_enabled' => 'boolean'];
    }
}

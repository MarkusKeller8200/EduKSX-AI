<?php

namespace App\Models;

use App\Access\AccountRestrictions;
use App\Models\Concerns\IsMainTable;
use EduKSX\Core\Access\Abilities;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rolle mit änderbaren Rechten (AI-F-18).
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property string $role_key
 * @property string $name
 * @property string|null $description
 * @property bool $is_fixed
 * @property bool $is_assignable
 */
class Role extends Model
{
    use IsMainTable, RecordsDataChanges;

    protected $guarded = [];

    public const ADMIN = 'admin';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_fixed' => 'boolean', 'is_assignable' => 'boolean'];
    }

    /** @return HasMany<RolePermission, $this> */
    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return list<string> Rechte der Rolle; die Administration hat immer alle ausser Einschränken und Aufheben (E84 f, h) */
    public function abilities(): array
    {
        return $this->role_key === self::ADMIN ? array_values(array_diff(array_keys(Abilities::all()), [AccountRestrictions::ABILITY, AccountRestrictions::CONFIRM_ABILITY])) : array_values($this->permissions->pluck('permission')->all());
    }
}

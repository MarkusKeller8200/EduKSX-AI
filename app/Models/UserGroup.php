<?php

namespace App\Models;

use App\Models\Concerns\IsMainTable;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Gruppe für Freigaben (AI-F-19).
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property string $name
 * @property string|null $description
 * @property string $source
 * @property int|null $usage_limit_tokens gemeinsam für alle Mitglieder
 */
class UserGroup extends Model
{
    use IsMainTable, RecordsDataChanges;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['usage_limit_tokens' => 'integer'];
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_group_members')->withPivot(['organization_id', 'created_at', 'created_by_id']);
    }
}

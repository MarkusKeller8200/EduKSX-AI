<?php

namespace App\Models;

use App\Enums\ProtectionLevel;
use App\Models\Concerns\IsMainTable;
use App\Models\Concerns\IsShared;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Wissenssammlung (AI-F-08).
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property string $owner_id
 * @property string $name
 * @property string|null $description
 * @property ProtectionLevel $protection_level
 * @property string $sharing_scope
 * @property User $owner
 */
class KnowledgeCollection extends Model
{
    use IsMainTable, IsShared, RecordsDataChanges;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['protection_level' => ProtectionLevel::class];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<KnowledgeFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(KnowledgeFile::class);
    }

    /** @return BelongsToMany<UserGroup, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, 'group_shares')->withPivot(['id', 'organization_id']);
    }
}

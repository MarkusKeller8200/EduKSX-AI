<?php

namespace App\Models;

use App\Enums\ProtectionLevel;
use App\Models\Concerns\IsMainTable;
use App\Models\Concerns\IsShared;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Assistent (AI-F-10).
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property string $owner_id
 * @property string $name
 * @property string|null $symbol
 * @property string|null $description
 * @property string|null $instructions
 * @property string|null $model_id
 * @property ProtectionLevel $protection_level
 * @property bool $web_search
 * @property list<string> $starters
 * @property string $sharing_scope
 * @property User $owner
 * @property LanguageModel|null $model
 */
class Assistant extends Model
{
    use IsMainTable, IsShared, RecordsDataChanges;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['protection_level' => ProtectionLevel::class, 'web_search' => 'boolean', 'starters' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<LanguageModel, $this> */
    public function model(): BelongsTo
    {
        return $this->belongsTo(LanguageModel::class, 'model_id');
    }

    /** @return BelongsToMany<KnowledgeCollection, $this> */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(KnowledgeCollection::class, 'assistant_collections')->withPivot(['organization_id', 'created_at', 'created_by_id']);
    }

    /** @return BelongsToMany<UserGroup, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, 'group_shares')->withPivot(['id', 'organization_id']);
    }
}

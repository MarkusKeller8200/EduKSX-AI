<?php

namespace App\Models;

use App\Models\Concerns\IsMainTable;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modell im Katalog (AI-F-15).
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property string $model_identifier
 * @property string $name
 * @property string|null $origin
 * @property string|null $license
 * @property string|null $parameter_size
 * @property int|null $context_tokens
 * @property string|null $model_card_url
 * @property string $purpose
 * @property string|null $description
 * @property bool $is_enabled
 * @property string $access_scope
 */
class LanguageModel extends Model
{
    use IsMainTable, RecordsDataChanges;

    protected $table = 'models';

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'context_tokens' => 'integer'];
    }

    /** @return HasMany<ModelCapability, $this> */
    public function capabilities(): HasMany
    {
        return $this->hasMany(ModelCapability::class, 'model_id');
    }

    /** @return HasMany<ModelDeployment, $this> */
    public function deployments(): HasMany
    {
        return $this->hasMany(ModelDeployment::class, 'model_id')->orderBy('priority')->orderBy('id');
    }

    /** @return BelongsToMany<UserGroup, $this> Gruppen, die das Modell verwenden dürfen; gilt nur bei `access_scope` «groups» */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, 'model_groups', 'model_id', 'user_group_id')->withPivot(['organization_id', 'created_at', 'created_by_id']);
    }

    public function can(string $capability): bool
    {
        return $this->capabilities->contains('capability', $capability);
    }
}

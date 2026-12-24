<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modell läuft auf einem Betriebsort.
 *
 * @property int $id
 * @property string $model_id
 * @property string $inference_endpoint_id
 * @property string|null $remote_model_name
 * @property int $priority
 * @property InferenceEndpoint $endpoint
 * @property LanguageModel $model
 */
class ModelDeployment extends Model
{
    use BelongsToOrganization;

    public const UPDATED_AT = null;

    protected $guarded = [];

    /** @return BelongsTo<InferenceEndpoint, $this> */
    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(InferenceEndpoint::class, 'inference_endpoint_id');
    }

    /** @return BelongsTo<LanguageModel, $this> */
    public function model(): BelongsTo
    {
        return $this->belongsTo(LanguageModel::class, 'model_id');
    }
}

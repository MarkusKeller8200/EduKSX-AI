<?php

namespace App\Models\Concerns;

use App\Support\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Mandant (G-06): jede Abfrage filtert auf die Organisation, jede neue Zeile erhält sie; dazu wer erstellt und geändert hat. */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', function (Builder $query): void {
            $query->where($query->qualifyColumn('organization_id'), Organization::id());
        });
        static::creating(function (Model $model): void {
            $model->setAttribute('organization_id', $model->getAttribute('organization_id') ?? Organization::id());
        });
    }

    protected static function stampAuthor(Model $model, bool $created): void
    {
        $id = Auth::id();
        if ($created) {
            $model->setAttribute('created_by_id', $model->getAttribute('created_by_id') ?? $id);
        }
        if ($id !== null || $created) {
            $model->setAttribute('updated_by_id', $id);
        }
    }
}

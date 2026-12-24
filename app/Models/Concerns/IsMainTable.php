<?php

namespace App\Models\Concerns;

use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/** Haupttabelle nach DB-Standard A3a: UUID, Mandant, Bearbeitungsstand, wer erstellt und geändert hat. */
trait IsMainTable
{
    use BelongsToOrganization, HasUuids, OptimisticLocking;

    public static function bootIsMainTable(): void
    {
        static::creating(function (self $model): void {
            self::stampAuthor($model, true);
            $model->setAttribute('lock_version', 1);
        });
        static::updating(fn (self $model) => self::stampAuthor($model, false));
    }
}

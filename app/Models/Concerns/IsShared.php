<?php

namespace App\Models\Concerns;

use App\Access\AccountRestrictions;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Freigabe «nur ich», «ausgewählte Gruppen», «ganze Organisation» für Assistenten und Sammlungen. */
trait IsShared
{
    /** @param Builder<static> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(function (Builder $q) use ($user): void {
            $q->where('owner_id', $user->id)
                ->orWhere('sharing_scope', 'organization')
                ->orWhere(fn (Builder $g) => $g->where('sharing_scope', 'groups')
                    ->whereHas('groups.members', fn (Builder $m) => $m->where('users.id', $user->id)));
        });
    }

    public function isVisibleTo(User $user): bool
    {
        return static::query()->whereKey($this->getKey())->visibleTo($user)->exists();
    }

    /** Bearbeiten: die verantwortliche Person und, bei freigegebenen Einträgen, die Administration. Private bleiben privat, Einträge eingeschränkter Konten unverändert. */
    public function isEditableBy(User $user): bool
    {
        return $this->owner_id === $user->id || ($this->sharing_scope !== 'private' && $user->can('administration.access') && ! AccountRestrictions::applies($this->owner));
    }
}

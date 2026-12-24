<?php

namespace App\Support;

use App\Models\Assistant;
use App\Models\KnowledgeCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Verknüpfungen mit den Pflichtspalten nach A3a setzen. */
final class Links
{
    /**
     * @param  BelongsToMany<covariant Model, covariant Model>  $relation
     * @param  list<string>  $ids
     */
    public static function sync(BelongsToMany $relation, array $ids): void
    {
        $current = $relation->allRelatedIds()->map(fn (mixed $id): string => (string) $id)->all();
        $relation->detach(array_values(array_diff($current, $ids)));
        $relation->attach(array_values(array_unique(array_diff($ids, $current))), [
            'organization_id' => Organization::id(), 'created_at' => now(), 'created_by_id' => Auth::id(),
        ]);
    }

    /** @param list<string> $groupIds nur bei Freigabe «ausgewählte Gruppen», sonst leer */
    public static function shareWith(Assistant|KnowledgeCollection $item, array $groupIds): void
    {
        $column = $item instanceof Assistant ? 'assistant_id' : 'knowledge_collection_id';
        DB::table('group_shares')->where($column, $item->id)->delete();
        DB::table('group_shares')->insert(array_map(fn (string $id): array => [
            'id' => (string) Str::uuid7(), 'organization_id' => Organization::id(), 'user_group_id' => $id, $column => $item->id,
        ], array_values(array_unique($groupIds))));
    }
}

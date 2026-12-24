<?php

namespace App\Http\Controllers\Api;

use App\Gateway\Gateway;
use App\Http\Controllers\Controller;
use App\Models\Assistant;
use App\Models\KnowledgeCollection;
use App\Support\Organization;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Was der angemeldeten Person im Chat zur Wahl steht: Modelle, Assistenten, Wissenssammlungen. */
class CatalogController extends Controller
{
    public function models(Request $request, Gateway $gateway): JsonResponse
    {
        return response()->json(['data' => $gateway->choices($this->user($request))])->withHeaders(ETag::privateHeaders());
    }

    public function assistants(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $favorites = DB::table('favorites')->where('user_id', $user->id)->pluck('assistant_id')->all();
        $map = fn (Assistant $a): array => [
            'id' => $a->id, 'name' => $a->name, 'symbol' => $a->symbol, 'description' => $a->description, 'protection_level' => $a->protection_level->value,
            'starters' => $a->starters, 'sharing_scope' => $a->sharing_scope, 'owner' => $a->owner->name, 'is_favorite' => in_array($a->id, $favorites, true),
        ];

        return response()->json(CursorPagination::paginate(Assistant::query()->with('owner')->visibleTo($user), $request, ['name'], 'name', $map))->withHeaders(ETag::privateHeaders());
    }

    public function collections(Request $request): JsonResponse
    {
        $map = fn (KnowledgeCollection $c): array => [
            'id' => $c->id, 'name' => $c->name, 'description' => $c->description, 'protection_level' => $c->protection_level->value,
            'sharing_scope' => $c->sharing_scope, 'owner' => $c->owner->name, 'file_count' => (int) $c->getAttribute('files_count'),
        ];

        return response()->json(CursorPagination::paginate(KnowledgeCollection::query()->with('owner')->withCount('files')->visibleTo($this->user($request)), $request, ['name'], 'name', $map))->withHeaders(ETag::privateHeaders());
    }

    public function addFavorite(Request $request, string $assistant): Response
    {
        $user = $this->user($request);
        $assistant = Assistant::query()->visibleTo($user)->findOrFail($assistant);
        DB::table('favorites')->insertOrIgnore(['organization_id' => Organization::id(), 'user_id' => $user->id, 'assistant_id' => $assistant->id, 'created_at' => now(), 'created_by_id' => $user->id]);

        return response()->noContent();
    }

    public function removeFavorite(Request $request, string $assistant): Response
    {
        DB::table('favorites')->where('user_id', $this->user($request)->id)->where('assistant_id', $assistant)->delete();

        return response()->noContent();
    }
}

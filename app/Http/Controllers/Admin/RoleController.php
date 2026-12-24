<?php

namespace App\Http\Controllers\Admin;

use App\Access\AccountRestrictions;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\RolePermission;
use EduKSX\Core\Access\Abilities;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Verwaltung › Rollen & Rechte (AI-F-18). Die Administration ist fest; «Verwaltung öffnen», Einschränken und Aufheben erhält keine andere Rolle. */
class RoleController extends Controller
{
    private const FIXED = ['administration.access', AccountRestrictions::ABILITY, AccountRestrictions::CONFIRM_ABILITY];

    public function index(): Response
    {
        $order = ['admin' => 0, 'editor' => 1, 'staff' => 2, 'privacy' => 3, 'president' => 4, 'learner' => 5];

        return Inertia::render('admin/rollen', [
            'roles' => Role::query()->with('permissions')->withCount('users')->get()->sortBy(fn (Role $r): int => $order[$r->role_key] ?? 9)->map(fn (Role $r): array => [
                'id' => $r->id, 'name' => $r->name, 'description' => $r->description, 'fixed' => $r->is_fixed, 'assignable' => $r->is_assignable,
                'permissions' => $r->abilities(), 'users' => (int) $r->getAttribute('users_count'), 'lock_version' => $r->lock_version,
            ])->values()->all(),
            'abilities' => array_map(fn (string $key, array $a): array => ['key' => $key, 'label' => $a['label'], 'fixed' => in_array($key, self::FIXED, true)], array_keys(Abilities::all()), Abilities::all()),
        ]);
    }

    public function update(Request $request, string $role): RedirectResponse
    {
        $role = Role::query()->with('permissions')->findOrFail($role);
        abort_if($role->is_fixed, 403);
        $role->assertLockVersion($request->input('lock_version'));
        $wanted = $request->validate(['permissions' => ['array'], 'permissions.*' => ['string', Rule::in(array_diff(array_keys(Abilities::all()), self::FIXED))]])['permissions'] ?? [];
        $before = array_values(array_diff($role->abilities(), self::FIXED));   // feste Rechte bleiben, wie sie sind
        DB::transaction(function () use ($role, $wanted, $before): void {
            $role->permissions()->whereIn('permission', array_diff($before, $wanted))->delete();
            foreach (array_unique(array_diff($wanted, $before)) as $permission) {
                RolePermission::query()->create(['role_id' => $role->id, 'permission' => $permission]);
            }
            $role->forceFill(['lock_version' => $role->lock_version + 1])->saveQuietly();
        });
        SecurityLog::record('roles.permissions_changed', $role->organization_id, ['role' => $role->role_key, 'added' => array_values(array_diff($wanted, $before)), 'removed' => array_values(array_diff($before, $wanted))]);

        return back()->with('status', "Die Rechte der Rolle «{$role->name}» sind gespeichert.");
    }
}

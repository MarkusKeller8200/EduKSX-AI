<?php

namespace App\Http\Controllers\Admin;

use App\Access\AccountRestrictions;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Links;
use App\Support\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Gruppen für Freigaben (AI-F-19). */
class GroupController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/gruppen', [
            'groups' => UserGroup::query()->with('members')->orderBy('name')->get()->map(fn (UserGroup $g): array => [
                'id' => $g->id, 'name' => $g->name, 'description' => $g->description, 'member_ids' => $g->members->modelKeys(), 'lock_version' => $g->lock_version,
            ])->all(),
            'users' => User::query()->orderBy('name')->get(['id', 'name'])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new UserGroup, 'Die Gruppe ist erstellt.');
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        $group = UserGroup::query()->findOrFail($group);
        $group->assertLockVersion($request->input('lock_version'));

        return $this->save($request, $group, 'Die Gruppe ist gespeichert.');
    }

    public function destroy(Request $request, string $group): RedirectResponse
    {
        $group = UserGroup::query()->findOrFail($group);
        foreach ($group->members()->whereKey(AccountRestrictions::ids())->get() as $account) {
            AccountRestrictions::assertWritable($account, $this->user($request), 'administration.access');
        }
        $group->delete();

        return back()->with('status', 'Die Gruppe ist gelöscht. Freigaben an diese Gruppe gelten nicht mehr. Modelle, die nur für sie freigegeben waren, kann niemand mehr wählen.');
    }

    private function save(Request $request, UserGroup $group, string $message): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('user_groups', 'name')->where('organization_id', Organization::id())->ignore($group->id)],
            'description' => ['nullable', 'string', 'max:300'],
            'member_ids' => ['array'], 'member_ids.*' => ['uuid', Rule::exists('users', 'id')->where('organization_id', Organization::id())],
        ]);
        // Die Zugehörigkeit eines eingeschränkten Kontos bleibt, wie sie ist
        $before = $group->exists ? $group->members()->allRelatedIds()->all() : [];
        $wanted = $data['member_ids'] ?? [];
        $changed = [...array_diff($before, $wanted), ...array_diff($wanted, $before)];
        foreach (User::query()->whereKey(array_intersect($changed, AccountRestrictions::ids()))->get() as $account) {
            AccountRestrictions::assertWritable($account, $this->user($request), 'administration.access');
        }
        DB::transaction(function () use ($group, $data): void {
            $group->fill(['name' => $data['name'], 'description' => $data['description'] ?? null])->save();
            Links::sync($group->members(), $data['member_ids'] ?? []);
        });

        return back()->with('status', $message);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Access\AccountRestrictions;
use App\Access\AccountService;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Links;
use EduKSX\Core\Auth\Passkeys;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Verwaltung › Benutzer & Gruppen (AI-F-19). */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $users = User::query()->with(['role', 'groups'])->orderBy('name')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->whereLike('name', '%'.addcslashes($search, '%_\\').'%')->orWhereLike('email', '%'.addcslashes($search, '%_\\').'%')))
            ->paginate(50)->withQueryString();

        return Inertia::render('admin/benutzer/index', [
            'users' => $users->through(fn (User $u): array => [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role->name, 'groups' => $u->groups->pluck('name')->all(),
                'blocked' => $u->is_blocked, 'last_active_on' => $u->last_active_on?->toDateString(), 'pending' => $u->password === null && ! $u->is_demo,
            ]),
            'search' => $search,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/benutzer/bearbeiten', ['account' => null] + $this->choices());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $user = DB::transaction(function () use ($data): User {
            $user = User::query()->create(['name' => $data['name'], 'email' => $data['email'], 'role_id' => $data['role_id']]);
            Links::sync($user->groups(), $data['group_ids'] ?? []);

            return $user;
        });
        AccountService::log('account.created', $user);

        return redirect("/admin/benutzer/{$user->id}")->with('status', 'Das Konto ist angelegt. Geben Sie der Person den Link zum Setzen des Passworts.')->with('setup_link', AccountService::setupLink($user));
    }

    public function edit(Request $request, string $user): Response
    {
        $account = User::query()->with(['groups', 'role'])->findOrFail($user);

        return Inertia::render('admin/benutzer/bearbeiten', [
            'account' => [
                'id' => $account->id, 'name' => $account->name, 'email' => $account->email, 'role_id' => $account->role_id, 'group_ids' => $account->groups->modelKeys(),
                'blocked' => $account->is_blocked, 'has_password' => $account->password !== null, 'two_factor' => $account->hasTwoFactor(), 'passkeys' => Passkeys::count($account->id),
                'self' => $account->id === $this->user($request)->id, 'demo' => $account->is_demo, 'lock_version' => $account->lock_version,
                'restricted' => AccountRestrictions::applies($account),
            ],
            'setupLink' => $request->session()->get('setup_link'),
        ] + $this->choices());
    }

    public function update(Request $request, string $user): RedirectResponse
    {
        $account = User::query()->with('role')->findOrFail($user);
        AccountRestrictions::assertWritable($account, $this->user($request), 'administration.access');
        $account->assertLockVersion($request->input('lock_version'));
        $data = $this->validated($request, $account);
        $roleChanged = $account->role_id !== $data['role_id'];
        DB::transaction(function () use ($account, $data, $roleChanged): void {
            if ($roleChanged) {
                AccountService::assertNotLastAdmin($account);
                AccountRestrictions::noteWithdrawal($account);
            }
            $account->fill(['name' => $data['name'], 'email' => $data['email'], 'role_id' => $data['role_id']])->save();
            Links::sync($account->groups(), $data['group_ids'] ?? []);
        });
        if ($roleChanged) {
            AccountService::log('account.role_changed', $account);
        }

        return back()->with('status', 'Das Konto ist gespeichert.');
    }

    /** Sperren schützt das Konto und bleibt darum auch bei eingeschränkter Bearbeitung möglich. */
    public function block(Request $request, string $user): RedirectResponse
    {
        $blocked = $request->validate(['blocked' => ['required', 'boolean']])['blocked'];
        $account = User::query()->with('role')->findOrFail($user);
        abort_if($account->id === $this->user($request)->id, 403);
        AccountService::block($account, (bool) $blocked);

        return back()->with('status', $blocked ? 'Das Konto ist gesperrt. Offene Sitzungen sind beendet.' : 'Das Konto ist wieder offen.');
    }

    /** Neuer Link zum Setzen des Passworts; der zweite Faktor wird dabei entfernt, weil er verloren sein kann. */
    public function reset(Request $request, string $user): RedirectResponse
    {
        $account = User::query()->with('role')->findOrFail($user);
        abort_if($account->id === $this->user($request)->id || $account->is_demo, 403);
        AccountRestrictions::assertWritable($account, $this->user($request), 'administration.access');
        AccountService::reset($account);

        return redirect("/admin/benutzer/{$account->id}")->with('status', 'Die Anmeldedaten sind zurückgesetzt. Geben Sie der Person den neuen Link persönlich weiter.')->with('setup_link', AccountService::setupLink($account));
    }

    public function destroy(Request $request, string $user): RedirectResponse
    {
        $account = User::query()->with('role')->findOrFail($user);
        abort_if($account->id === $this->user($request)->id, 403);
        AccountRestrictions::assertWritable($account, $this->user($request), 'administration.access');
        AccountService::delete($account, $this->user($request));

        return redirect('/admin/benutzer')->with('status', 'Das Konto und seine Unterhaltungen sind gelöscht. Freigegebene Assistenten und Sammlungen gehören jetzt Ihnen.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $user): array
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user?->id)],
            // «Lernende» ist nicht zuweisbar, solange der Zugang nicht geklärt ist (AI8)
            'role_id' => ['required', 'uuid', Rule::exists('roles', 'id')->where(fn ($q) => $q->where('is_assignable', true))],
            'group_ids' => ['array'], 'group_ids.*' => ['uuid', Rule::exists('user_groups', 'id')],
        ]);
    }

    /** @return array<string, mixed> */
    private function choices(): array
    {
        return [
            'roles' => Role::query()->where('is_assignable', true)->orderBy('name')->get(['id', 'name', 'description'])->all(),
            'groups' => UserGroup::query()->orderBy('name')->get(['id', 'name'])->all(),
        ];
    }
}

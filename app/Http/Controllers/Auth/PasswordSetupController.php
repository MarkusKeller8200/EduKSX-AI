<?php

namespace App\Http\Controllers\Auth;

use App\Access\AccountService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Passwort über den Link der Administration setzen; der Link gilt 72 Stunden und nur einmal. */
class PasswordSetupController extends Controller
{
    public function create(Request $request, string $user): Response
    {
        $account = $this->account($request, $user);

        return Inertia::render('auth/passwort-setzen', ['email' => $account->email, 'action' => $request->fullUrl(), 'minLength' => PasswordRules::MIN_WITHOUT_SECOND_FACTOR]);
    }

    public function store(Request $request, string $user): RedirectResponse
    {
        $account = $this->account($request, $user);
        $data = $request->validate(['password' => ['required', 'string', 'confirmed', 'max:'.PasswordRules::MAX, PasswordRules::rule(false)]]);
        $account->forceFill(['password' => $data['password']])->save();
        LocalLogin::log('password.set', Organization::id(), new Actor('user', $account->id));

        return redirect('/anmelden')->with('status', 'Das Passwort ist gesetzt. Melden Sie sich jetzt an.');
    }

    private function account(Request $request, string $id): User
    {
        $account = User::query()->where('is_blocked', false)->where('is_demo', false)->find($id);
        abort_unless($request->hasValidSignature() && $account !== null && hash_equals(AccountService::stamp($account), (string) $request->query('stand')), 403);

        return $account;
    }
}

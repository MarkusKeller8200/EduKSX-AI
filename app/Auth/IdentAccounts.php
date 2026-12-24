<?php

namespace App\Auth;

use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Federation\AccountResolver;
use EduKSX\Core\Federation\Identity;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Anmeldung mit EduKSX-Ident: verknüpft ein bestehendes Konto nach einmaliger Bestätigung mit dem Passwort. Neue Konten
 * legt die Administration an (provision liefert null), solange Ident keine Zuweisung zum Modul `ai` kennt.
 */
final class IdentAccounts implements AccountResolver
{
    public function find(string $accountId): ?Authenticatable
    {
        return Str::isUuid($accountId) ? User::query()->find($accountId) : null;
    }

    public function findByLogin(string $login): ?Authenticatable
    {
        return User::query()->where('email', Str::lower(trim($login)))->first();
    }

    public function isLocked(Authenticatable $account): bool
    {
        return ! $account instanceof User || $account->is_blocked;
    }

    public function isPrivileged(Authenticatable $account): bool
    {
        return $account instanceof User && ($account->hasTwoFactor() || $account->can('administration.access'));
    }

    public function verifyPassword(Authenticatable $account, #[\SensitiveParameter] string $password): bool
    {
        return $account instanceof User && $account->password !== null && Hash::check($password, $account->password);
    }

    public function verifySecondFactor(Authenticatable $account, #[\SensitiveParameter] string $code): bool
    {
        return $account instanceof User && SecondFactor::verify($account, $code);
    }

    public function provision(Identity $identity): ?Authenticatable
    {
        return null;
    }

    public function login(Request $request, Authenticatable $account, Identity $identity): Response
    {
        abort_unless($account instanceof User, 403);
        // Der eigene zweite Faktor gilt weiter: ohne ihn bleibt die Verwaltung zu
        SecondFactor::login($request, $account, null);
        LocalLogin::log('login.succeeded', Organization::id(), new Actor('user', $account->id), ['method' => 'ident']);

        return redirect()->intended('/');
    }
}

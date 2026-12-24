<?php

namespace App\Http\Controllers\Auth;

use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\LoginThrottle;
use EduKSX\Core\Auth\PasskeyFailed;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Auth\RecoveryCodes;
use EduKSX\Core\Auth\StepUp;
use EduKSX\Core\Auth\Totp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * «Konto › Sicherheit»: Passkeys, Authenticator-App, Passwort. Hat das Konto schon einen zweiten Faktor, verlangt jede
 * Änderung eine Sitzung mit diesem Faktor; sonst genügte ein erbeutetes Passwort, um einen eigenen Faktor einzurichten.
 */
class SecurityController extends Controller
{
    private const SETUP = 'two_factor.setup';

    public function show(Request $request): Response
    {
        $user = $this->user($request);
        $secret = $request->session()->get(self::SETUP);

        return Inertia::render('konto/sicherheit', [
            'passkeysAvailable' => Passkeys::available(),
            'passkeys' => Passkeys::forOwner($user->id),
            'twoFactor' => $user->hasTwoFactor(),
            'recoveryCodesLeft' => count($user->two_factor_recovery_codes ?? []),
            'secondFactorPassed' => SecondFactor::passed($request),
            'mayChange' => $this->mayChange($request, $user),
            'hasPassword' => $user->password !== null,
            'setup' => is_string($secret) ? ['secret' => $secret, 'uri' => Totp::uri($secret, $user->email, 'EduKSX-AI')] : null,
            'recoveryCodes' => $request->session()->get('recovery_codes'),
            'ident' => (bool) config('eduksx.federation.routes'),
        ]);
    }

    public function passkeyOptions(Request $request): JsonResponse
    {
        $user = $this->assertMayChange($request);

        return response()->json(Passkeys::registrationOptions($request, $user->id, $user->email));
    }

    public function storePasskey(Request $request): RedirectResponse
    {
        $user = $this->assertMayChange($request);
        $data = $request->validate(['response' => ['required', 'string', 'max:20000'], 'label' => ['required', 'string', 'max:'.Passkeys::LABEL_MAX]]);
        try {
            Passkeys::register($request, $user->id, (string) $data['response'], (string) $data['label']);
        } catch (PasskeyFailed $e) {
            throw ValidationException::withMessages(['label' => match ($e->reason) {
                'already_registered' => 'Dieser Passkey ist schon eingerichtet.',
                'label' => 'Bitte eine kurze Bezeichnung ohne Sonderzeichen wählen.',
                default => 'Der Passkey konnte nicht eingerichtet werden. Bitte nochmals versuchen.',
            }]);
        }
        // Der Passkey wurde eben mit Benutzerverifikation geprüft: gilt als zweiter Faktor dieser Sitzung
        SecondFactor::confirm($request, $user);

        return redirect()->intended('/konto/sicherheit')->with('status', 'Der Passkey ist eingerichtet.');
    }

    public function destroyPasskey(Request $request, string $passkey): RedirectResponse
    {
        $user = $this->assertMayChange($request);
        try {
            Passkeys::remove($user->id, $passkey, $user->isAdmin(), $user->hasTwoFactor());
        } catch (PasskeyFailed $e) {
            return back()->with('error', $e->reason === 'last_factor'
                ? 'Das ist der letzte zweite Faktor. Richten Sie zuerst einen anderen ein.'
                : 'Der Passkey wurde nicht gefunden.');
        }

        return back()->with('status', 'Der Passkey ist entfernt.');
    }

    public function startTwoFactor(Request $request): RedirectResponse
    {
        $this->assertMayChange($request);
        $request->session()->put(self::SETUP, Totp::secret());

        return redirect('/konto/sicherheit#app');
    }

    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $user = $this->assertMayChange($request);
        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);
        $secret = $request->session()->get(self::SETUP);
        $step = is_string($secret) ? Totp::verify($secret, preg_replace('/\s+/', '', (string) $data['code']) ?? '') : null;
        if ($step === null) {
            throw ValidationException::withMessages(['code' => 'Der Code stimmt nicht. Prüfen Sie die Uhrzeit des Geräts und versuchen Sie es nochmals.']);
        }
        $codes = RecoveryCodes::generate();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_last_step' => $step, 'two_factor_recovery_codes' => $codes['hashes']])->save();
        $request->session()->forget(self::SETUP);
        SecondFactor::confirm($request, $user);
        LocalLogin::log('two_factor.enabled', Organization::id());

        return redirect('/konto/sicherheit')->with('status', 'Die Authenticator-App ist eingerichtet.')->with('recovery_codes', $codes['plain']);
    }

    public function destroyTwoFactor(Request $request): RedirectResponse
    {
        $user = $this->assertMayChange($request);
        if ($user->isAdmin() && Passkeys::count($user->id) === 0) {
            return back()->with('error', 'Das ist der letzte zweite Faktor. Richten Sie zuerst einen Passkey ein.');
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null, 'two_factor_recovery_codes' => null])->save();
        LocalLogin::log('two_factor.disabled', Organization::id());

        return back()->with('status', 'Die Authenticator-App ist entfernt.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $this->assertMayChange($request);
        $key = 'password:'.$user->id;
        abort_if(LoginThrottle::blockedFor($key, $request->ip()) > 0, 429);
        $data = $request->validate([
            'current_password' => [$user->password !== null ? 'required' : 'nullable', 'string', 'max:'.PasswordRules::MAX],
            'password' => ['required', 'string', 'confirmed', 'max:'.PasswordRules::MAX, PasswordRules::rule($user->hasTwoFactor())],
        ]);
        if ($user->password !== null && ! Hash::check((string) $data['current_password'], $user->password)) {
            LoginThrottle::hit($key, $request->ip());

            throw ValidationException::withMessages(['current_password' => 'Das bisherige Passwort stimmt nicht.']);
        }
        $user->forceFill(['password' => $data['password']])->save();
        LocalLogin::log('password.changed', Organization::id());

        return back()->with('status', 'Das Passwort ist geändert.');
    }

    private function mayChange(Request $request, User $user): bool
    {
        $protected = $user->hasTwoFactor() || Passkeys::count($user->id) > 0;

        return ! $user->is_demo && (! $protected || (SecondFactor::passed($request) && StepUp::isFresh($request)));
    }

    private function assertMayChange(Request $request): User
    {
        $user = $this->user($request);
        if (! $this->mayChange($request, $user)) {
            throw ValidationException::withMessages(['session' => $user->is_demo
                ? 'Demo-Konten haben keine eigenen Anmeldedaten.'
                : 'Melden Sie sich für Änderungen an der Sicherheit neu mit dem zweiten Faktor an (höchstens 10 Minuten her).']);
        }

        return $user;
    }
}

<?php

namespace App\Auth;

use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\RecoveryCodes;
use EduKSX\Core\Auth\StepUp;
use EduKSX\Core\Auth\Totp;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Zweiter Faktor in der Sitzung: Code aus der Authenticator-App, Wiederherstellungscode oder Passkey. */
final class SecondFactor
{
    public const PENDING = 'login.pending';

    private const PASSED = 'login.second_factor';

    public static function passed(Request $request): bool
    {
        return $request->session()->get(self::PASSED) === Auth::id() && Auth::id() !== null;
    }

    /** Hat das Konto einen zweiten Faktor, muss er in dieser Sitzung geprüft und frisch sein; ohne genügt die Anmeldung. */
    public static function freshIfSetUp(Request $request, User $user): bool
    {
        return (! $user->hasTwoFactor() && Passkeys::count($user->id) === 0) || (self::passed($request) && StepUp::isFresh($request));
    }

    /** Anmelden und Sitzungskennung erneuern; $factor nennt den geprüften zweiten Faktor oder null. */
    public static function login(Request $request, User $user, ?string $factor): void
    {
        $request->session()->forget([self::PENDING, self::PASSED]);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        if ($factor !== null) {
            self::confirm($request, $user);
        }
    }

    public static function confirm(Request $request, User $user): void
    {
        $request->session()->put(self::PASSED, $user->id);
        StepUp::confirmed($request);
    }

    /** Code prüfen; ein Zeitschritt und ein Wiederherstellungscode gelten je nur einmal. */
    public static function verify(User $user, string $code): bool
    {
        if (! $user->hasTwoFactor()) {
            return false;
        }
        $code = trim($code);
        $step = Totp::verify((string) $user->two_factor_secret, preg_replace('/\s+/', '', $code) ?? '', $user->two_factor_last_step);
        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }
        $remaining = RecoveryCodes::use($code, $user->two_factor_recovery_codes ?? []);
        if ($remaining === null) {
            return false;
        }
        $user->forceFill(['two_factor_recovery_codes' => $remaining])->save();
        LocalLogin::log('recovery_code.used', Organization::id(), new Actor('user', $user->id));

        return true;
    }
}

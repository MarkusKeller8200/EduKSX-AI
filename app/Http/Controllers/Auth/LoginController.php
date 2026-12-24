<?php

namespace App\Http\Controllers\Auth;

use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Demo;
use App\Support\Organization;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\LoginThrottle;
use EduKSX\Core\Auth\PasskeyFailed;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Federation\Federation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Anmeldung nach KONZEPT-ANMELDUNG: Passkey zuerst, Passwort als Rückfall, EduKSX-Ident als weiterer Anbieter. */
class LoginController extends Controller
{
    public function create(Request $request): Response
    {
        Inertia::clearHistory();

        return Inertia::render('auth/login', [
            'passkeys' => Passkeys::available(),
            'ident' => (bool) config('eduksx.federation.routes'),
            'identFailed' => $request->session()->has(Federation::FAILURE),
            'demoAccounts' => Demo::enabled()
                ? User::query()->with('role')->where('is_demo', true)->orderBy('name')->get()
                    ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role->name])->all()
                : [],
            'hasAccounts' => User::query()->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:'.PasswordRules::MAX],
        ]);
        $email = Str::lower(trim((string) $data['email']));
        $this->assertNotThrottled($email, $request, 'email');

        $user = User::query()->where('email', $email)->first();
        // auch ohne Konto ein Vergleich, damit die Antwortzeit nichts über Konten verrät
        $matches = Hash::check((string) $data['password'], $user->password ?? self::dummyHash());
        if ($user === null || $user->password === null || ! $matches || $user->is_blocked) {
            LoginThrottle::hit($email, $request->ip());
            LocalLogin::log('login.failed', Organization::id(), $user !== null ? new Actor('user', $user->id) : null, ['step' => 'password']);

            throw ValidationException::withMessages(['email' => 'E-Mail oder Passwort stimmt nicht.']);
        }
        LoginThrottle::clear($email, $request->ip());

        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put(SecondFactor::PENDING, ['id' => $user->id, 'at' => now()->getTimestamp()]);

            return redirect('/anmelden/code');
        }
        SecondFactor::login($request, $user, null);
        LocalLogin::log('login.succeeded', Organization::id(), new Actor('user', $user->id), ['method' => 'password', 'factors' => 1]);

        return redirect()->intended('/');
    }

    public function code(Request $request): Response|RedirectResponse
    {
        return $this->pending($request) === null ? redirect('/anmelden') : Inertia::render('auth/code');
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = $this->pending($request);
        if ($user === null) {
            return redirect('/anmelden')->with('error', 'Die Anmeldung ist abgelaufen. Bitte nochmals beginnen.');
        }
        $this->assertNotThrottled('code:'.$user->id, $request, 'code');
        if (! SecondFactor::verify($user, (string) $data['code'])) {
            LoginThrottle::hit('code:'.$user->id, $request->ip());
            LocalLogin::log('login.failed', Organization::id(), new Actor('user', $user->id), ['step' => 'second_factor']);

            throw ValidationException::withMessages(['code' => 'Der Code stimmt nicht oder wurde schon verwendet.']);
        }
        LoginThrottle::clear('code:'.$user->id, $request->ip());
        SecondFactor::login($request, $user, 'code');
        LocalLogin::log('login.succeeded', Organization::id(), new Actor('user', $user->id), ['method' => 'password', 'factors' => 2]);

        return redirect()->intended('/');
    }

    public function passkeyOptions(Request $request): JsonResponse
    {
        return response()->json(Passkeys::loginOptions($request));
    }

    public function passkey(Request $request): JsonResponse
    {
        $data = $request->validate(['response' => ['required', 'string', 'max:20000']]);
        $this->assertNotThrottled('passkey', $request, 'response');
        try {
            $id = Passkeys::login($request, (string) $data['response'], fn (string $id): bool => User::query()->whereKey($id)->where('is_blocked', false)->exists());
        } catch (PasskeyFailed) {
            LoginThrottle::hit('passkey', $request->ip());

            throw ValidationException::withMessages(['response' => 'Die Anmeldung mit Passkey hat nicht geklappt. Versuchen Sie es nochmals oder verwenden Sie das Passwort.']);
        }
        SecondFactor::login($request, User::query()->findOrFail($id), 'passkey');

        return response()->json(['redirect' => $request->session()->pull('url.intended', '/')]);
    }

    /** Nur in der Vorführung: Demo-Konto ohne Passwort öffnen. */
    public function demo(Request $request, string $user): RedirectResponse
    {
        abort_unless(Demo::enabled(), 404);
        SecondFactor::login($request, User::query()->where('is_demo', true)->findOrFail($user), 'demo');

        return redirect('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $id = Auth::id();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();
        if (is_string($id)) {
            LocalLogin::log('session.logout', Organization::id(), new Actor('user', $id));
        }

        return redirect('/anmelden')->with('status', 'Sie sind abgemeldet.');
    }

    private function pending(Request $request): ?User
    {
        $pending = $request->session()->get(SecondFactor::PENDING);
        if (! is_array($pending) || now()->getTimestamp() - (int) $pending['at'] > 300) {
            return null;
        }

        return User::query()->whereKey($pending['id'])->where('is_blocked', false)->first();
    }

    private function assertNotThrottled(string $account, Request $request, string $field): void
    {
        $wait = LoginThrottle::blockedFor($account, $request->ip());
        if ($wait > 0) {
            LocalLogin::log('login.locked', Organization::id(), null, ['wait_seconds' => $wait]);

            throw ValidationException::withMessages([$field => "Zu viele Versuche. Bitte in {$wait} Sekunden nochmals."]);
        }
    }

    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(bin2hex(random_bytes(16)));
    }
}

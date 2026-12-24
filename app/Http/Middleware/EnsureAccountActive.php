<?php

namespace App\Http\Middleware;

use App\Access\AccountRestrictions;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Eine Sperre wirkt sofort, auch in offenen Sitzungen; dazu das Datum der letzten Aktivität (nur der Tag). */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return $next($request);
        }
        if ($user->is_blocked) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->is('api/*') ? abort(401) : redirect('/anmelden')->with('error', 'Dieses Konto ist gesperrt. Bitte wenden Sie sich an die Administration.');
        }
        if ($user->last_active_on?->isToday() !== true && ! AccountRestrictions::applies($user)) {
            User::query()->whereKey($user->id)->toBase()->update(['last_active_on' => now()->toDateString()]);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Auth\SecondFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Die Verwaltung öffnet nur mit zweitem Faktor in dieser Sitzung (AN5): Code aus der App oder Passkey. */
class EnsureSecondFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (SecondFactor::passed($request)) {
            return $next($request);
        }
        abort_if($request->is('api/*'), 403);
        $request->session()->put('url.intended', $request->isMethod('GET') ? $request->fullUrl() : '/admin');

        return redirect('/konto/sicherheit')->with('error', 'Für die Verwaltung braucht es einen zweiten Faktor. Richten Sie einen Passkey oder eine Authenticator-App ein und melden Sie sich danach damit an.');
    }
}

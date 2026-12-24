<?php

namespace App\Http\Middleware;

use App\Access\AccountRestrictions;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ein eingeschränktes Konto liest und lädt herunter, ändert aber nichts und stellt keine Fragen (DB-Standard B13).
 * An einer Stelle für alle Routen, damit keine neue vergessen geht; offen bleibt nur die eigene Anmeldung.
 */
class EnsureProcessingAllowed
{
    private const ALWAYS = ['abmelden', 'abmelden/*', 'anmelden', 'anmelden/*', 'passwort/*', 'konto/passkeys', 'konto/passkeys/*', 'konto/zweiter-faktor', 'konto/passwort'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && ! $request->isMethodSafe() && ! $request->is(...self::ALWAYS)) {
            AccountRestrictions::assertWritable($user, $user, null, $request->is('api/*'));
        }

        return $next($request);
    }
}

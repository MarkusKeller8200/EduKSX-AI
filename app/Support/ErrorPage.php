<?php

namespace App\Support;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Freundliche Fehlerseite für 403, 404, 419, 429, 500 und 503; die API antwortet mit problem+json aus eduksx/core. */
final class ErrorPage
{
    public static function respond(Response $response, Throwable $e, Request $request): Response
    {
        $status = $response->getStatusCode();
        if ($request->is('api/*') || $request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
            return $response;
        }
        if ($status === 419) {
            return back()->with('error', 'Die Seite war zu lange offen. Bitte nochmals versuchen.');
        }
        if (! in_array($status, [403, 404, 409, 429, 500, 503], true) || (config('app.debug') && $status === 500)) {
            return $response;
        }

        return Inertia::render('fehler', ['status' => $status])->toResponse($request)->setStatusCode($status);
    }
}

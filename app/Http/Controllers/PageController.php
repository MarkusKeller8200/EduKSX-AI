<?php

namespace App\Http\Controllers;

use App\Models\AiSetting;
use App\Models\User;
use App\Support\AppVersion;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Seiten für alle, auch ohne Anmeldung: Hilfe, Datenschutz, Rechtliches, Impressum, KI-Hinweise, Versionen, Entwicklung. */
class PageController extends Controller
{
    public function help(): Response
    {
        return Inertia::render('info/hilfe');
    }

    public function privacy(Request $request): Response
    {
        return Inertia::render('info/datenschutz', ['retentionDays' => AiSetting::current()->retention_days, 'legal' => config('ai.legal')]);
    }

    public function legal(): Response
    {
        return Inertia::render('info/rechtliches', ['repository' => config('ai.footer.repository')]);
    }

    public function imprint(): Response
    {
        return Inertia::render('info/impressum', ['legal' => config('ai.legal')]);
    }

    public function ai(): Response
    {
        return Inertia::render('info/ki-hinweise');
    }

    public function versions(): Response
    {
        // nur der Teil ab dem ersten Abschnitt; Kommentare und Kopf der Datei braucht hier niemand
        $changelog = (string) @file_get_contents(base_path('CHANGELOG.md'));
        $start = strpos($changelog, "\n## ");

        return Inertia::render('info/versionen', [
            'version' => AppVersion::version(), 'build' => AppVersion::build(),
            'changelog' => trim(preg_replace('/<!--.*?-->/s', '', $start !== false ? substr($changelog, $start) : '') ?? ''),
        ]);
    }

    public function developer(): Response
    {
        return Inertia::render('info/entwickler', ['repository' => config('ai.footer.repository')]);
    }

    public function sitemap(Request $request): Response
    {
        return Inertia::render('sitemap', ['signedIn' => $request->user() instanceof User]);
    }

    public function apiDocs(): Response
    {
        return Inertia::render('info/api', ['spec' => json_decode((string) file_get_contents(base_path('openapi/ai-v1.json')), true)]);
    }
}

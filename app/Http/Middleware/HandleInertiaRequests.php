<?php

namespace App\Http\Middleware;

use App\Access\AccountRestrictions;
use App\Models\AiSetting;
use App\Models\User;
use App\Support\AppVersion;
use App\Support\Demo;
use Closure;
use EduKSX\Core\Access\Abilities;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** Seiten mit Anmeldung nie zwischenspeichern: «Zurück» nach dem Abmelden zeigt sonst alte Inhalte. */
    public function handle(Request $request, Closure $next): Response
    {
        $signedIn = $request->user() !== null;
        $response = parent::handle($request, $next);
        if ($signedIn && ! $response->headers->has('X-Accel-Buffering')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            // Nur Anzeigename, Rolle und Rechte; keine weiteren Kontodaten an die Oberfläche
            'auth' => $user instanceof User ? [
                'user' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role->name],
                'can' => array_fill_keys($user->role->abilities(), true) + array_fill_keys(array_keys(Abilities::all()), false),
            ] : null,
            'restrictionNotice' => fn (): ?array => $user instanceof User ? AccountRestrictions::notice($user) : null,
            'organization' => fn (): ?string => $user instanceof User ? AiSetting::current()->display_name : null,
            'demo' => Demo::enabled(),
            'flash' => [
                'status' => $request->hasSession() ? $request->session()->get('status') : null,
                'error' => $request->hasSession() ? $request->session()->get('error') : null,
            ],
            'footer' => fn (): array => self::footer(),
        ];
    }

    /** @return array<string, mixed> Angaben für `AppFooter` aus `@eduksx/ui`; Quellcode der laufenden Version nach AGPL-3.0 §13 */
    public static function footer(): array
    {
        $repository = rtrim((string) config('ai.footer.repository'), '/');
        $build = strtolower(trim((string) config('ai.footer.build')));
        $source = $repository.(preg_match('/^[0-9a-f]{7,40}$/', $build) === 1 ? '/tree/'.$build : '');
        $links = [
            ['label' => 'KI-Hinweise', 'href' => '/ki-hinweise'],
            ['label' => 'Impressum', 'href' => '/impressum'],
            ['label' => 'API', 'href' => '/api/docs'],
            ['label' => 'Entwicklung', 'href' => '/entwickler'],
        ];
        foreach (['data_license' => 'Datenlizenz', 'pages' => 'Dokumentation', 'support' => 'Unterstützen'] as $key => $label) {
            if ((string) config('ai.footer.'.$key) !== '') {
                $links[] = ['label' => $label, 'href' => (string) config('ai.footer.'.$key), 'external' => true];
            }
        }

        return [
            'version' => AppVersion::version(),
            'stage' => AppVersion::stage(),
            'build' => AppVersion::stage() === 'stabil' ? null : AppVersion::build(),
            'versionHref' => '/versionen',
            'helpHref' => '/hilfe',
            'privacyHref' => '/datenschutz',
            'legalHref' => '/rechtliches',
            'sourceUrl' => $source,
            'sourceLicense' => 'AGPL-3.0',
            'issuesUrl' => (string) config('ai.footer.issues') !== '' ? (string) config('ai.footer.issues') : null,
            'links' => $links,
        ];
    }
}

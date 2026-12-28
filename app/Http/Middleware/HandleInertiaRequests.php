<?php

namespace App\Http\Middleware;

use App\Access\AccountRestrictions;
use App\Models\AiSetting;
use App\Models\User;
use App\Support\AppVersion;
use App\Support\Demo;
use App\Support\Organization;
use Closure;
use EduKSX\Core\Access\Abilities;
use EduKSX\Core\Platform\IdentModules;
use EduKSX\Core\Platform\ModuleList;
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
            'modules' => fn (): array => $user instanceof User ? self::modules($request) : [],
            'demo' => Demo::enabled(),
            'flash' => [
                'status' => $request->hasSession() ? $request->session()->get('status') : null,
                'error' => $request->hasSession() ? $request->session()->get('error') : null,
            ],
            'footer' => fn (): array => self::footer(),
        ];
    }

    /**
     * Module für den Wechsel in der Kopfzeile (#15): nach der Anmeldung mit EduKSX-Ident dessen Liste, sonst jene des Betriebs.
     *
     * @return list<array{key: string, name: string, url: string, icon?: string}>
     */
    private static function modules(Request $request): array
    {
        $list = IdentModules::fromSession($request->hasSession() ? $request->session() : null, Organization::id());

        return $list === null ? ModuleList::forSwitcher() : array_map(function (array $m): array {
            $link = ['key' => $m['module'], 'name' => $m['name'], 'url' => $m['url']];

            return isset($m['icon']) ? $link + ['icon' => $m['icon']] : $link;
        }, $list);
    }

    /** @return array<string, mixed> Angaben für `AppFooter` aus `@eduksx/ui`; Quellcode der laufenden Version nach AGPL-3.0 §13 */
    public static function footer(): array
    {
        $repository = rtrim((string) config('ai.footer.repository'), '/');
        $build = strtolower(trim((string) config('ai.footer.build')));
        $source = $repository.(preg_match('/^[0-9a-f]{7,40}$/', $build) === 1 ? '/tree/'.$build : '');
        $optional = fn (string $key): ?string => (string) config('ai.footer.'.$key) !== '' ? (string) config('ai.footer.'.$key) : null;

        return [
            'version' => AppVersion::version(),
            'stage' => AppVersion::stage(),
            'build' => AppVersion::stage() === 'stabil' ? null : AppVersion::build(),
            'versionHref' => '/versionen',
            'helpHref' => '/hilfe',
            'privacyHref' => '/datenschutz',
            'legalHref' => '/rechtliches',
            'imprintHref' => '/impressum',
            'apiHref' => '/api/docs',
            'developerHref' => '/entwickler',
            'aiHref' => '/ki-hinweise',
            'dataLicense' => $optional('data_license') !== null ? 'Datenlizenz' : null,
            'dataLicenseUrl' => $optional('data_license'),
            'pagesUrl' => $optional('pages'),
            'sponsorUrl' => $optional('support'),
            'sourceUrl' => $source,
            'sourceLicense' => 'AGPL-3.0',
            'issuesUrl' => $optional('issues'),
        ];
    }
}

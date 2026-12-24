<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

/** Sitemap nach EduKSX-Architektur, KONZEPT-MODULVORLAGE §4.5: Suchmaschinen (S5, S6) und Vollständigkeit (S7). */
final class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private const SOURCES = ['resources/js/lib/sitemap.ts', 'resources/js/lib/nav.ts'];

    /** GET-Routen ohne eigene Seite im Menü; neue Einträge nur mit Grund */
    private const NOT_PAGES = [
        // die Sitemap selbst; Ablauf der Anmeldung; Link aus der Einladung
        '/sitemap', '/anmelden/code', '/passwort/{user}',
        // Weiterleitung
        '/admin',
        // Downloads und JSON
        '/assistenten/{assistant}/export', '/konto/daten/export', '/transkription/{transcription}/text', '/wissen/{collection}/dateien/{file}', '/openapi/ai-v1.json',
    ];

    /** Technik: API und Endpunkte von Laravel, Inertia und eduksx/core */
    private const TECHNICAL = '#^/(api/v1/|_inertia/|storage/|\.well-known/|(up|health|metrics|robots\.txt|sitemap\.xml)$|anmelden/ident|abmelden/ident|ident/)#';

    public function test_every_page_is_in_the_sitemap(): void
    {
        $missing = array_filter($this->pages(), fn (string $uri): bool => ! in_array($uri, self::NOT_PAGES, true)
            && preg_match(self::TECHNICAL, $uri) !== 1 && ! str_contains($this->source(), "'{$uri}'"));

        $this->assertSame([], array_values($missing), 'Seiten fehlen in resources/js/lib/sitemap.ts');
    }

    public function test_every_entry_has_a_route(): void
    {
        preg_match_all("#(?:path: |href: |link\\()'(/[^'\\s]*)'#", $this->source(), $found);
        $this->assertNotEmpty($found[1]);

        $this->assertSame([], array_values(array_diff($found[1], $this->pages())));
        $this->assertSame([], array_values(array_diff(self::NOT_PAGES, $this->pages())));
    }

    public function test_nothing_is_indexed_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false)->assertDontSee('Sitemap:', false);
        $this->get('/sitemap.xml')->assertNotFound();
        $this->get('/hilfe')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_only_public_pages_are_indexed_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config(['app.url' => 'https://ai.schule.example']);

        $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>https://ai.schule.example/hilfe</loc>', $xml);
        foreach (['/anmelden', '/admin', '/chat', '/assistenten', '/wissen', '/konto', '/passwort'] as $path) {
            $this->assertStringNotContainsString('ai.schule.example'.$path, $xml);
        }
        $this->get('/hilfe')->assertHeaderMissing('X-Robots-Tag');
        $this->get('/anmelden')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    private function source(): string
    {
        return implode("\n", array_map(fn (string $file): string => (string) file_get_contents(base_path($file)), self::SOURCES));
    }

    /** @return list<string> */
    private function pages(): array
    {
        $routes = array_filter(RouteFacade::getRoutes()->getRoutes(), fn (Route $r): bool => in_array('GET', $r->methods(), true));

        return array_values(array_unique(array_map(fn (Route $r): string => '/'.ltrim($r->uri(), '/'), $routes)));
    }
}

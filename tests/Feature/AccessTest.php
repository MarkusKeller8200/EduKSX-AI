<?php

namespace Tests\Feature;

use App\Models\Assistant;
use App\Models\Conversation;
use App\Models\Role;
use App\Models\User;
use App\Support\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteObject;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Anmeldung, Rollen, Mandant (G-05, G-06). */
class AccessTest extends TestCase
{
    use RefreshDatabase;

    private const PUBLIC = [
        'hilfe', 'datenschutz', 'rechtliches', 'impressum', 'ki-hinweise', 'versionen', 'entwickler', 'sitemap', 'api/docs', 'openapi/ai-v1.json', 'up',
        'anmelden', 'anmelden/code', 'anmelden/passkey', 'anmelden/passkey/optionen', 'anmelden/demo/{user}', 'passwort/{user}',
    ];

    public function test_every_route_is_protected_or_deliberately_public(): void
    {
        $open = collect(Route::getRoutes()->getRoutes())
            ->reject(fn (RouteObject $r): bool => in_array('auth', $r->gatherMiddleware(), true))
            ->map(fn (RouteObject $r): string => $r->uri())->unique()
            ->reject(fn (string $uri): bool => in_array($uri, self::PUBLIC, true))->values()->all();
        // nur noch Endpunkte der Plattform aus eduksx/core
        foreach ($open as $uri) {
            $this->assertMatchesRegularExpression('#^(\.well-known/|health|metrics$|api/v1/(health|manifest|events)|version|robots\.txt$|sitemap\.xml$|livez|readyz|anmelden/ident|abmelden/ident|storage/|ident/)#', $uri);
        }
    }

    public function test_public_pages_work_without_login(): void
    {
        foreach (['hilfe', 'datenschutz', 'rechtliches', 'impressum', 'ki-hinweise', 'versionen', 'entwickler', 'sitemap', 'api/docs', 'anmelden'] as $path) {
            $this->get('/'.$path)->assertOk();
        }
        $this->get('/')->assertRedirect('/anmelden');
        $this->getJson('/api/v1/me/conversations')->assertUnauthorized();
        $this->get('/gibt-es-nicht')->assertNotFound();
    }

    public function test_administration_needs_role_and_second_factor(): void
    {
        foreach (['staff', 'editor'] as $role) {
            $this->signIn($role);
            $this->get('/admin/benutzer')->assertForbidden();
            $this->put('/admin/datenschutz', [])->assertForbidden();
        }
        $this->signIn('admin');
        $this->get('/admin/benutzer')->assertRedirect();
        $this->signInAdmin();
        foreach (['systemzustand', 'organisation', 'datenschutz', 'benutzer', 'benutzer/neu', 'gruppen', 'rollen', 'modelle', 'modelle/neu', 'betriebsorte', 'betriebsorte/neu', 'werkzeuge', 'werkzeuge/neu'] as $page) {
            $this->get('/admin/'.$page)->assertOk();
        }
    }

    public function test_right_taken_from_a_role_applies_at_once(): void
    {
        $this->signInAdmin();
        $role = Role::query()->where('role_key', 'staff')->sole();
        $this->put("/admin/rollen/{$role->id}", ['permissions' => ['conversations.write'], 'lock_version' => $role->lock_version])->assertSessionHasNoErrors();
        $this->signIn();
        $this->postJson('/api/v1/me/conversations', ['protection_level' => 'confidential'])->assertForbidden();
        $this->postJson('/api/v1/me/conversations', ['protection_level' => 'internal'])->assertCreated();
        $this->get('/assistenten/neu')->assertForbidden();
    }

    public function test_administration_cannot_be_granted_through_the_matrix(): void
    {
        $this->signInAdmin();
        $role = Role::query()->where('role_key', 'staff')->sole();
        $this->put("/admin/rollen/{$role->id}", ['permissions' => ['administration.access'], 'lock_version' => $role->lock_version])->assertSessionHasErrors();
        $admin = Role::query()->where('role_key', 'admin')->sole();
        $this->put("/admin/rollen/{$admin->id}", ['permissions' => [], 'lock_version' => $admin->lock_version])->assertForbidden();
    }

    public function test_second_organization_is_invisible(): void
    {
        $user = $this->signIn();
        $this->conversation($user);
        Assistant::query()->create(['owner_id' => $user->id, 'name' => 'A', 'protection_level' => 'internal', 'sharing_scope' => 'organization', 'starters' => []]);
        Organization::run('01937a00-0000-7000-8000-00000000000b', function (): void {
            $this->assertSame(0, Conversation::query()->count());
            $this->assertSame(0, Assistant::query()->count());
            $this->assertSame(0, User::query()->count());
        });
        $this->assertSame(1, Conversation::query()->count());
    }
}

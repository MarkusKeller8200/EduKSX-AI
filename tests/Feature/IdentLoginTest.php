<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Organization;
use Database\Factories\UserFactory;
use EduKSX\Core\Testing\FakeIdent;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Anmeldung mit EduKSX-Ident (#12) mit dem Test-Anbieter aus EduKSX-Core, mit der echten Konfiguration des Moduls. */
class IdentLoginTest extends TestCase
{
    use RefreshDatabase;

    private const ENV = ['EDUKSX_IDENT_ISSUER' => FakeIdent::ISSUER, 'EDUKSX_IDENT_CLIENT_ID' => 'fake-client-1', 'EDUKSX_FEDERATION_IDENT_SECRET' => 'fake-secret-0001'];

    private FakeIdent $ident;

    /** @var array{array<string, mixed>, array<string, mixed>} */
    private array $before;

    /** Konfiguration mit den Angaben für Ident neu lesen, bevor die Routen entstehen; `.env` ist dann schon geladen. */
    public function createApplication()
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $this->traitsUsedByTest = class_uses_recursive(static::class);
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app): void {
            $this->before = [$_SERVER, $_ENV];
            $_SERVER = self::ENV + $_SERVER;
            $_ENV = self::ENV + $_ENV;
            $app->make('config')->set('eduksx', require $app->configPath('eduksx.php'));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $provider = config('eduksx.federation.providers.ident');
        $this->ident = FakeIdent::install('ai');
        config(['eduksx.federation.providers.ident' => $provider]);
        $this->ident->organization = Organization::id();
        Http::fake([FakeIdent::ISSUER.'/api/v1/me/modules*' => Http::response(['organization' => Organization::id(), 'modules' => [['module' => 'flow', 'name' => 'EduKSX-Flow', 'url' => 'https://flow.schule.example']]])]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        [$_SERVER, $_ENV] = $this->before;
    }

    private function atIdent(): TestResponse
    {
        return $this->get($this->ident->authorize((string) $this->get('/anmelden/extern/ident')->assertRedirect()->headers->get('Location')));
    }

    private function link(User $user): void
    {
        $this->followRedirects($this->atIdent())->assertOk();
        $this->assertGuest();
        $this->post('/anmelden/extern/verknuepfen', ['login' => $user->email, 'password' => UserFactory::PASSWORD])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_account_is_linked_once_and_then_signs_in_with_its_modules(): void
    {
        $this->assertStringContainsString('href="/anmelden/extern/ident"', (string) file_get_contents(resource_path('js/pages/auth/login.tsx')));
        $user = User::factory()->create();
        $this->link($user);
        $this->post('/abmelden')->assertRedirect('/anmelden');
        $this->assertGuest();

        $this->atIdent()->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertInertia(fn ($page) => $page->has('modules', 1)->where('modules.0.key', 'flow'));
    }

    public function test_a_blocked_account_stays_out(): void
    {
        $user = User::factory()->create();
        $this->link($user);
        $this->post('/abmelden');
        $user->forceFill(['is_blocked' => true])->save();
        $this->atIdent();
        $this->assertGuest();
    }

    public function test_an_unknown_person_gets_no_account(): void
    {
        $this->atIdent();
        $this->assertGuest();
        $this->assertSame(0, User::query()->count());
    }
}

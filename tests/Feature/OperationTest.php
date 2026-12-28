<?php

namespace Tests\Feature;

use App\Gateway\GatewayException;
use App\Gateway\UrlGuard;
use App\Models\AiSetting;
use App\Models\Conversation;
use App\Models\InferenceEndpoint;
use App\Models\MessageAttachment;
use App\Models\UsageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Betriebsorte, Adressen, Löschfristen (AI-F-17, AI-F-21, AI-NF-02, AI-P-08). */
class OperationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, bool}> */
    public static function addresses(): array
    {
        return [
            'intern eingetragen' => ['https://gpu.schule.example/v1', true],
            'intern eingetragen ohne TLS' => ['http://gpu.schule.example/v1', true],
            'öffentlich' => ['https://anbieter.example/v1', true],
            'öffentlich ohne TLS' => ['http://anbieter.example/v1', false],
            'Name zeigt ins interne Netz' => ['https://intern.example/v1', false],
            'Loopback' => ['https://127.0.0.1/v1', false],
            'Metadaten' => ['https://169.254.169.254/latest', false],
            'IPv6-Loopback' => ['https://[::1]/v1', false],
            'IPv4 in IPv6' => ['https://[::ffff:10.0.0.1]/v1', false],
            'anderes Protokoll' => ['file:///etc/passwd', false],
            'Zugangsdaten in der Adresse' => ['https://a:b@anbieter.example', false],
        ];
    }

    #[DataProvider('addresses')]
    public function test_which_addresses_the_server_may_call(string $url, bool $allowed): void
    {
        if (! $allowed) {
            $this->expectException(GatewayException::class);
        }
        $this->assertFalse(UrlGuard::options($url)['allow_redirects']);
    }

    /** @param array<string, mixed> $more
     * @return array<string, mixed> */
    private static function input(array $more = []): array
    {
        return $more + ['name' => 'Ort', 'endpoint_kind' => 'ch_api', 'base_url' => self::PROVIDER, 'subject_to_cloud_act' => false, 'dpa_status' => 'signed', 'max_protection_level' => 'internal', 'approval_status' => 'approved', 'is_active' => true];
    }

    public function test_rules_for_endpoints(): void
    {
        $this->signInAdmin();
        foreach ([
            'dpa_status' => ['dpa_status' => 'open'],
            'is_active' => ['approval_status' => 'in_review'],
            'max_protection_level' => ['max_protection_level' => 'sensitive'],
            'approval_status' => ['endpoint_kind' => 'foreign'],
            'base_url' => ['endpoint_kind' => 'internal', 'dpa_status' => 'not_needed'],
            'secret_reference' => ['secret_reference' => 'sk-abc123'],
        ] as $field => $change) {
            $this->post('/admin/betriebsorte', self::input($change))->assertSessionHasErrors($field);
        }
        $this->assertSame(0, InferenceEndpoint::query()->where('name', 'Ort')->count());
        $this->post('/admin/betriebsorte', self::input())->assertSessionHasNoErrors();
        $this->assertNotNull(InferenceEndpoint::query()->where('name', 'Ort')->sole()->approved_on);
    }

    public function test_connection_check(): void
    {
        $this->signInAdmin();
        $endpoint = $this->endpoint();
        Http::fakeSequence()->push(['data' => []])->push('', 401);
        $this->post("/admin/betriebsorte/{$endpoint->id}/pruefen")->assertSessionHas('status');
        $this->post("/admin/betriebsorte/{$endpoint->id}/pruefen")->assertSessionHas('error');
    }

    public function test_stale_form_does_not_overwrite(): void
    {
        $this->signInAdmin();
        $endpoint = $this->endpoint('ch_api', 'internal');
        $this->put("/admin/betriebsorte/{$endpoint->id}", self::input(['name' => 'Erste', 'lock_version' => 1]))->assertSessionHasNoErrors();
        $this->put("/admin/betriebsorte/{$endpoint->id}", self::input(['name' => 'Zweite', 'lock_version' => 1]))->assertSessionHas('error');
        $this->assertSame('Erste', $endpoint->refresh()->name);
    }

    public function test_retention_deletes_old_conversations_with_files(): void
    {
        $user = $this->signIn();
        AiSetting::current()->fill(['retention_days' => 30])->save();
        $this->model($this->endpoint());
        Http::fake(['*' => self::sse('Ja.')]);
        $id = $this->postJson('/api/v1/me/attachments', ['file' => UploadedFile::fake()->createWithContent('a.txt', 'Text')])->json('data.id');
        $old = $this->conversation($user);
        $this->travel(2)->seconds(); // das Fragen ändert die Unterhaltung in der Datenbank, auch die Version
        $this->ask($old, 'x', ['attachment_ids' => [$id]]);
        $old->refresh()->forceFill(['last_activity_at' => now()->subDays(31)])->save();
        UsageEvent::query()->update(['occurred_at' => now()->subDays(31)]);
        $pinned = $this->conversation($user, ['is_pinned' => true, 'last_activity_at' => now()->subDays(364)]);
        $this->conversation($user, ['is_pinned' => true, 'last_activity_at' => now()->subDays(366)]);
        $this->getJson("/api/v1/me/conversations/{$pinned->id}")->assertJsonPath('data.pinned_until', now()->addDay()->toIso8601ZuluString());
        $this->getJson("/api/v1/me/conversations/{$old->id}")->assertJsonPath('data.pinned_until', null);
        $recent = $this->conversation($user, ['last_activity_at' => now()->subDays(29)]);
        $orphan = $this->postJson('/api/v1/me/attachments', ['file' => UploadedFile::fake()->createWithContent('b.txt', 'Text')])->json('data.id');
        MessageAttachment::query()->whereKey($orphan)->update(['created_at' => now()->subDays(2)]);

        $this->artisan('ai:loeschfristen --vorschau')->assertSuccessful();
        $this->assertSame(4, Conversation::query()->count());
        $this->artisan('ai:loeschfristen')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$pinned->id, $recent->id], Conversation::query()->pluck('id')->all());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(0, UsageEvent::query()->count());
    }

    public function test_first_admin_command_and_base_data(): void
    {
        $this->artisan('ai:einrichten')->assertSuccessful();
        $this->artisan('ai:einrichten')->assertSuccessful();
        $this->assertSame(0, InferenceEndpoint::query()->where('is_active', true)->count());
        $this->artisan('ai:erster-admin', ['email' => 'leitung@schule.example', '--name' => 'Leitung Muster'])->assertSuccessful()->expectsOutputToContain('/passwort/');
        $this->artisan('ai:erster-admin', ['email' => 'leitung@schule.example'])->assertFailed();
    }
}

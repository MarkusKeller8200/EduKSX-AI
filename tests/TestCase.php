<?php

namespace Tests;

use App\Gateway\UrlGuard;
use App\Models\Conversation;
use App\Models\InferenceEndpoint;
use App\Models\LanguageModel;
use App\Models\ModelCapability;
use App\Models\ModelDeployment;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** Alle Personen, Adressen und Inhalte in den Tests sind erfunden. */
abstract class TestCase extends BaseTestCase
{
    protected const LOCAL = 'https://gpu.schule.example/v1';

    protected const PROVIDER = 'https://anbieter.example/v1';

    /** Im Test löst Laravel CommandStarting nicht aus, darum entsteht das Schema hier vor der ersten Migration. */
    protected function setUpTraits()
    {
        if (in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            AppServiceProvider::ensureSchema();
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Http::preventStrayRequests();
        UrlGuard::resolveUsing(fn (string $host): array => ['gpu.schule.example' => ['10.1.2.3'], 'intern.example' => ['10.9.9.9']][$host] ?? ['8.8.8.8']);
    }

    protected function tearDown(): void
    {
        UrlGuard::resolveUsing(null);
        parent::tearDown();
    }

    protected function signIn(string $role = 'staff'): User
    {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user);

        return $user;
    }

    /** Administration mit bestätigtem zweitem Faktor. */
    protected function signInAdmin(): User
    {
        $user = User::factory()->role('admin')->withTwoFactor()->create();
        $this->actingAs($user)->withSession(['login.second_factor' => $user->id]);

        return $user;
    }

    /** @param array<string, mixed> $attributes */
    protected function endpoint(string $kind = 'internal', string $level = 'sensitive', array $attributes = []): InferenceEndpoint
    {
        return InferenceEndpoint::query()->create($attributes + [
            'name' => $kind === 'internal' ? 'GPU-Server' : 'Anbieter', 'endpoint_kind' => $kind, 'location' => 'Musterwil', 'base_url' => $kind === 'internal' ? self::LOCAL : self::PROVIDER,
            'dpa_status' => $kind === 'internal' ? 'not_needed' : 'signed', 'max_protection_level' => $level, 'approval_status' => 'approved', 'is_active' => true,
        ]);
    }

    /** @param list<string> $capabilities */
    protected function model(InferenceEndpoint $endpoint, string $name = 'Testmodell', array $capabilities = ['text'], string $purpose = 'chat'): LanguageModel
    {
        $model = LanguageModel::query()->create(['name' => $name, 'model_identifier' => 'test/'.md5($name), 'purpose' => $purpose, 'is_enabled' => true]);
        foreach ($capabilities as $capability) {
            ModelCapability::query()->create(['model_id' => $model->id, 'capability' => $capability]);
        }
        ModelDeployment::query()->create(['model_id' => $model->id, 'inference_endpoint_id' => $endpoint->id, 'priority' => 100]);

        return $model;
    }

    /** @param array<string, mixed> $attributes */
    protected function conversation(User $user, array $attributes = []): Conversation
    {
        return Conversation::query()->create($attributes + ['user_id' => $user->id, 'title' => 'Test', 'protection_level' => 'internal', 'last_activity_at' => now()]);
    }

    /** Antwort eines Betriebsorts als Ereignisstrom, laufend in den Empfänger geschrieben wie bei einer echten Verbindung. */
    protected static function sse(string ...$parts): Closure
    {
        return self::streamed(self::lines(...$parts));
    }

    protected static function streamed(string $body): Closure
    {
        return function (Request $request, array $options) use ($body): PromiseInterface {
            foreach (str_split($body, 17) as $bytes) {
                $options['sink']->write($bytes);
            }

            return Http::response('');
        };
    }

    private static function lines(string ...$parts): string
    {
        $lines = array_map(fn (string $p): string => 'data: '.json_encode(['choices' => [['delta' => ['content' => $p]]]]), $parts);
        $lines[] = 'data: '.json_encode(['choices' => [['delta' => new \stdClass, 'finish_reason' => 'stop']]]);
        $lines[] = 'data: '.json_encode(['choices' => [], 'usage' => ['prompt_tokens' => 12, 'completion_tokens' => 7]]);

        return implode("\n\n", $lines)."\n\ndata: [DONE]\n\n";
    }

    /** Frage senden und den ganzen Ereignisstrom lesen. */
    protected function ask(Conversation $conversation, string $content = 'Wie lange dauert eine Lektion?', array $more = []): string
    {
        $response = $this->postJson("/api/v1/me/conversations/{$conversation->id}/messages", ['content' => $content] + $more)->assertOk();

        return $response->streamedContent();
    }
}

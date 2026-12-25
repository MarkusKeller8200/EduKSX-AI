<?php

namespace Tests\Feature;

use App\Gateway\ChatClient;
use App\Models\InferenceEndpoint;
use App\Models\LanguageModel;
use App\Models\ModelDeployment;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Übertragung über eine echte Verbindung: `Http::fake()` umgeht curl und findet Fehler in dessen Optionen nicht. */
class StreamingTest extends TestCase
{
    private Process $server;

    private string $address;

    protected function setUp(): void
    {
        parent::setUp();
        Http::allowStrayRequests();
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->address = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        config(['ai.internal_hosts' => [$this->address]]);
        $this->server = new Process([(string) (new PhpExecutableFinder)->find(false), '-d', 'output_buffering=0', '-d', 'upload_max_filesize=30M', '-d', 'post_max_size=30M', '-S', $this->address, base_path('tests/Fixtures/openai-server.php')]);
        $this->server->start();
        for ($i = 0; $i < 100 && ! @fsockopen('tcp://'.$this->address); $i++) {
            usleep(50_000);
        }
    }

    protected function tearDown(): void
    {
        $this->server->stop(0);
        parent::tearDown();
    }

    private function deployment(): ModelDeployment
    {
        return (new ModelDeployment)
            ->setRelation('endpoint', new InferenceEndpoint(['base_url' => "http://{$this->address}/v1", 'api_style' => 'openai', 'endpoint_kind' => 'internal']))
            ->setRelation('model', new LanguageModel(['model_identifier' => 'test']));
    }

    public function test_a_recording_arrives_complete(): void
    {
        $size = 5 * 1024 * 1024;
        $text = app(ChatClient::class)->transcribe($this->deployment(), str_repeat('x', $size), 'mp3', 'audio/mpeg');
        $this->assertSame("test aufnahme.mp3 {$size}", $text);
    }

    public function test_parts_arrive_while_the_model_is_still_writing(): void
    {
        $client = app(ChatClient::class);
        $client->ping($this->deployment()->endpoint);
        $times = [];
        $result = $client->stream($this->deployment(), [['role' => 'user', 'content' => 'x']], [], function () use (&$times): void {
            $times[] = microtime(true);
        }, fn (): bool => false);
        $this->assertCount(20, $times);
        $this->assertGreaterThan(0.5, $times[19] - $times[0]);
        $this->assertSame('complete', $result->finish);
        $this->assertSame(20, $result->outputTokens);
        $this->assertStringStartsWith('Wört0 Wört1', $result->content);
    }

    public function test_stop_ends_the_request(): void
    {
        $parts = 0;
        $result = app(ChatClient::class)->stream($this->deployment(), [['role' => 'user', 'content' => 'x']], [], function () use (&$parts): void {
            $parts++;
        }, function () use (&$parts): bool {
            return $parts >= 3;
        });
        $this->assertSame('stopped', $result->finish);
        $this->assertLessThan(6, $parts);
    }

    public function test_stop_works_before_the_first_word(): void
    {
        $started = microtime(true);
        $result = app(ChatClient::class)->stream($this->deployment(), [['role' => 'user', 'content' => 'langsam']], [], fn () => null, fn (): bool => microtime(true) - $started > 0.5);
        $this->assertSame('stopped', $result->finish);
        $this->assertLessThan(3, microtime(true) - $started);
    }
}

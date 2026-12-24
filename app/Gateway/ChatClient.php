<?php

namespace App\Gateway;

use App\Models\InferenceEndpoint;
use App\Models\ModelDeployment;
use Closure;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

/** OpenAI-kompatible Schnittstelle eines Betriebsorts (AI-NF-01): Chat als Ereignisstrom, Einbettung, Prüfung. */
class ChatClient
{
    public function __construct(private readonly DemoModel $demo) {}

    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  list<array<string, mixed>>  $tools
     * @param  Closure(string): void  $onDelta
     * @param  Closure(): bool  $stopped  bricht die Anfrage ab, sobald die Person nicht mehr zuhört
     */
    public function stream(ModelDeployment $deployment, array $messages, array $tools, Closure $onDelta, Closure $stopped): ChatResult
    {
        if ($deployment->endpoint->api_style === 'demo') {
            return $this->demo->stream($messages, $onDelta, $stopped);
        }
        $result = new ChatResult;
        $buffer = '';
        $aborted = false;
        $failure = null;
        $sink = FnStream::decorate(Utils::streamFor(''), [
            'write' => function (string $bytes) use (&$buffer, &$aborted, &$failure, $result, $onDelta, $stopped): int {
                if ($stopped()) {
                    $aborted = true;

                    return 0;   // beendet die Übertragung beim Betriebsort
                }
                $buffer .= $bytes;
                while (($end = strpos($buffer, "\n")) !== false) {
                    $line = trim(substr($buffer, 0, $end));
                    $buffer = substr($buffer, $end + 1);
                    try {
                        self::read($line, $result, $onDelta);
                    } catch (Throwable $e) {
                        $failure = $e;

                        return 0;
                    }
                }

                return strlen($bytes);
            },
        ]);

        $body = [
            'model' => $deployment->remote_model_name ?: $deployment->model->model_identifier,
            'messages' => $messages,
            'stream' => true,
            'stream_options' => ['include_usage' => true],
            'max_tokens' => (int) config('ai.limits.output_tokens'),
        ];
        if ($tools !== []) {
            $body['tools'] = $tools;
        }
        $url = rtrim($deployment->endpoint->base_url, '/').'/chat/completions';
        $options = UrlGuard::options($url);
        // auch während das Modell noch rechnet: regelmässig prüfen, ob die Person die Antwort abgebrochen hat
        $options['curl'][CURLOPT_NOPROGRESS] = false;
        $options['curl'][CURLOPT_XFERINFOFUNCTION] = function () use ($stopped, &$aborted): int {
            $aborted = $aborted || $stopped();

            return $aborted ? 1 : 0;
        };

        try {
            $response = $this->request($deployment->endpoint, (int) config('ai.timeouts.request'))
                ->withOptions($options + ['sink' => $sink])->post($url, $body);
        } catch (ConnectionException|RequestException $e) {
            if ($failure !== null) {
                throw $failure;
            }
            if ($aborted) {
                $result->finish = 'stopped';

                return $result;
            }
            throw new GatewayException('Der Betriebsort antwortet nicht.', previous: $e);
        }
        if ($failure !== null) {
            throw $failure;
        }
        if ($aborted) {
            $result->finish = 'stopped';

            return $result;
        }
        if (! $response->successful()) {
            throw new GatewayException(self::describe($response->status()));
        }
        if ($buffer !== '') {
            self::read(trim($buffer), $result, $onDelta);
        }

        return $result;
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embed(ModelDeployment $deployment, array $texts): array
    {
        if ($deployment->endpoint->api_style === 'demo') {
            return $this->demo->embed($texts);
        }
        $url = rtrim($deployment->endpoint->base_url, '/').'/embeddings';
        try {
            $response = $this->request($deployment->endpoint, 120)->withOptions(UrlGuard::options($url))
                ->post($url, ['model' => $deployment->remote_model_name ?: $deployment->model->model_identifier, 'input' => $texts]);
        } catch (ConnectionException $e) {
            throw new GatewayException('Der Betriebsort für den Suchindex antwortet nicht.', previous: $e);
        }
        if (! $response->successful()) {
            throw new GatewayException(self::describe($response->status()));
        }
        $vectors = array_map(
            fn (mixed $row): array => array_map('floatval', (array) (is_array($row) ? ($row['embedding'] ?? []) : [])),
            array_values((array) $response->json('data')),
        );
        if (count($vectors) !== count($texts) || in_array([], $vectors, true)) {
            throw new GatewayException('Der Betriebsort hat keine gültigen Vektoren geliefert.');
        }

        /** @var list<list<float>> $vectors */
        return $vectors;
    }

    /** Verbindung prüfen («Verbindung testen»): Liste der Modelle abrufen, keine Inhalte senden. */
    public function ping(InferenceEndpoint $endpoint): void
    {
        if ($endpoint->api_style === 'demo') {
            return;
        }
        $url = rtrim($endpoint->base_url, '/').'/models';
        try {
            $response = $this->request($endpoint, 15)->withOptions(UrlGuard::options($url))->get($url);
        } catch (ConnectionException $e) {
            throw new GatewayException('Keine Verbindung.', previous: $e);
        }
        if (! $response->successful()) {
            throw new GatewayException(self::describe($response->status()));
        }
    }

    private function request(InferenceEndpoint $endpoint, int $timeout): PendingRequest
    {
        $request = Http::acceptJson()->asJson()->connectTimeout((int) config('ai.timeouts.connect'))->timeout($timeout)->withUserAgent('EduKSX-AI');
        $secret = SecretStore::get($endpoint->secret_reference);

        return $secret === null ? $request : $request->withToken($secret);
    }

    /** @param Closure(string): void $onDelta */
    private static function read(string $line, ChatResult $result, Closure $onDelta): void
    {
        if (! str_starts_with($line, 'data:')) {
            return;
        }
        $data = json_decode(trim(substr($line, 5)), true);
        if (! is_array($data)) {
            return;   // «[DONE]» oder Leerzeile
        }
        if (isset($data['error'])) {
            throw new GatewayException('Der Betriebsort hat die Antwort mit einem Fehler beendet.');
        }
        if (is_array($data['usage'] ?? null)) {
            $result->inputTokens = (int) ($data['usage']['prompt_tokens'] ?? 0);
            $result->outputTokens = (int) ($data['usage']['completion_tokens'] ?? 0);
        }
        $choice = $data['choices'][0] ?? null;
        if (! is_array($choice)) {
            return;
        }
        if (($choice['finish_reason'] ?? null) === 'length') {
            $result->finish = 'length';
        }
        $text = $choice['delta']['content'] ?? null;
        if (is_string($text) && $text !== '') {
            $result->content .= $text;
            $onDelta($text);
        }
        foreach ((array) ($choice['delta']['tool_calls'] ?? []) as $call) {
            $index = (int) ($call['index'] ?? 0);
            $result->toolCalls[$index] ??= ['id' => '', 'name' => '', 'arguments' => ''];
            $result->toolCalls[$index]['id'] .= (string) ($call['id'] ?? '');
            $result->toolCalls[$index]['name'] .= (string) ($call['function']['name'] ?? '');
            $result->toolCalls[$index]['arguments'] .= (string) ($call['function']['arguments'] ?? '');
        }
    }

    private static function describe(int $status): string
    {
        return match (true) {
            $status === 401, $status === 403 => 'Der Betriebsort lehnt den Zugangsschlüssel ab.',
            $status === 404 => 'Der Betriebsort kennt dieses Modell oder diese Adresse nicht.',
            $status === 413, $status === 400, $status === 422 => 'Der Betriebsort lehnt die Anfrage ab, vielleicht ist sie zu lang.',
            $status === 429 => 'Der Betriebsort ist ausgelastet.',
            $status >= 300 && $status < 400 => 'Der Betriebsort leitet weiter; bitte die endgültige Adresse eintragen.',
            default => "Der Betriebsort meldet einen Fehler ({$status}).",
        };
    }
}

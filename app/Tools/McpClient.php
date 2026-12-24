<?php

namespace App\Tools;

use App\Gateway\GatewayException;
use App\Gateway\SecretStore;
use App\Gateway\UrlGuard;
use App\Models\Tool;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use stdClass;

/**
 * Model Context Protocol über «Streamable HTTP» (AI-F-14). Angeboten werden nur Werkzeuge, die der Server als rein lesend
 * kennzeichnet (`readOnlyHint`); alle anderen kennt EduKSX-AI nicht. Eine persönliche Anmeldung reicht das Modul noch nicht
 * weiter: Eine Anbindung sieht deshalb nur, was ihr eigener Zugang sehen darf.
 */
class McpClient
{
    private const PROTOCOL = '2025-06-18';

    private const MAX_TOOLS = 12;

    /** @return list<array{name: string, description: string, schema: array<string, mixed>|stdClass}> */
    public function readOnlyTools(Tool $tool): array
    {
        try {
            // Als JSON merken: Der Zwischenspeicher stellt keine Objekte wieder her
            $json = Cache::remember("mcp-tools:{$tool->id}:{$tool->lock_version}", 600, fn (): string => (string) json_encode($this->listTools($tool)));
        } catch (GatewayException) {
            return [];   // ohne Werkzeug antwortet das Modell trotzdem
        }

        /** @var list<array{name: string, description: string, schema: array<string, mixed>}> $tools */
        $tools = (array) json_decode($json, true);

        return array_map(fn (array $t): array => ['name' => $t['name'], 'description' => $t['description'], 'schema' => $t['schema'] ?: new stdClass], $tools);
    }

    /** @return list<array{name: string, description: string, schema: array<string, mixed>}> */
    public function listTools(Tool $tool): array
    {
        $session = $this->open($tool);
        $result = $this->rpc($tool, $session, 'tools/list', []);
        $tools = [];
        foreach ((array) ($result['tools'] ?? []) as $entry) {
            if (! is_array($entry) || ($entry['annotations']['readOnlyHint'] ?? false) !== true || count($tools) >= self::MAX_TOOLS) {
                continue;
            }
            $tools[] = ['name' => (string) $entry['name'], 'description' => mb_substr((string) ($entry['description'] ?? ''), 0, 400), 'schema' => (array) ($entry['inputSchema'] ?? [])];
        }

        return $tools;
    }

    /** @param array<array-key, mixed> $arguments */
    public function call(Tool $tool, string $name, array $arguments): string
    {
        if (! in_array($name, array_column($this->readOnlyTools($tool), 'name'), true)) {
            throw new GatewayException('Dieses Werkzeug ist nicht freigegeben.');
        }
        $result = $this->rpc($tool, $this->open($tool), 'tools/call', ['name' => $name, 'arguments' => $arguments === [] ? new stdClass : $arguments]);
        $text = [];
        foreach ((array) ($result['content'] ?? []) as $part) {
            if (is_array($part) && ($part['type'] ?? null) === 'text') {
                $text[] = (string) $part['text'];
            }
        }

        return $text !== [] ? implode("\n", $text) : 'Keine Angaben gefunden.';
    }

    private function open(Tool $tool): ?string
    {
        $response = $this->send($tool, null, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => [
            'protocolVersion' => self::PROTOCOL, 'capabilities' => new stdClass, 'clientInfo' => ['name' => 'EduKSX-AI', 'version' => '1'],
        ]]);
        self::result($response);
        $session = $response->header('Mcp-Session-Id') ?: null;
        $this->send($tool, $session, ['jsonrpc' => '2.0', 'method' => 'notifications/initialized']);

        return $session;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function rpc(Tool $tool, ?string $session, string $method, array $params): array
    {
        return self::result($this->send($tool, $session, ['jsonrpc' => '2.0', 'id' => 2, 'method' => $method, 'params' => $params === [] ? new stdClass : $params]));
    }

    /** @param array<string, mixed> $message */
    private function send(Tool $tool, ?string $session, array $message): Response
    {
        $url = (string) $tool->server_url;
        $headers = ['Accept' => 'application/json, text/event-stream', 'MCP-Protocol-Version' => self::PROTOCOL] + ($session !== null ? ['Mcp-Session-Id' => $session] : []);
        $request = Http::asJson()->withHeaders($headers)->timeout((int) config('ai.timeouts.tool'))->withUserAgent('EduKSX-AI')->withOptions(UrlGuard::options($url));
        $secret = SecretStore::get($tool->secret_reference);
        try {
            $response = ($secret !== null ? $request->withToken($secret) : $request)->post($url, $message);
        } catch (ConnectionException $e) {
            throw new GatewayException('Das Werkzeug antwortet nicht.', previous: $e);
        }
        if (! $response->successful()) {
            throw new GatewayException('Das Werkzeug meldet einen Fehler ('.$response->status().').');
        }

        return $response;
    }

    /** @return array<string, mixed> */
    private static function result(Response $response): array
    {
        $body = $response->body();
        $candidates = str_starts_with(strtolower($response->header('Content-Type')), 'text/event-stream')
            ? array_map(fn (string $line): string => trim(substr($line, 5)), array_filter(explode("\n", $body), fn (string $line): bool => str_starts_with($line, 'data:')))
            : [$body];
        foreach ($candidates as $json) {
            $data = json_decode($json, true);
            if (is_array($data) && is_array($data['result'] ?? null)) {
                return $data['result'];
            }
        }

        throw new GatewayException('Das Werkzeug hat keine gültige Antwort geliefert.');
    }
}

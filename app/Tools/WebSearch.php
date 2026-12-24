<?php

namespace App\Tools;

use App\Chat\Source;
use App\Gateway\GatewayException;
use App\Gateway\SecretStore;
use App\Gateway\UrlGuard;
use App\Models\Tool;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Websuche über eine SearXNG-Instanz (JSON-Format), nur bei «öffentlich» (AI-F-13). Hinaus geht nur die Frage selbst, ohne
 * Verlauf, Anhänge oder Angaben zur Person. Gelesen werden Titel und Kurztexte, keine fremden Seiten.
 */
class WebSearch
{
    /** @return list<Source> */
    public function search(Tool $tool, string $question): array
    {
        $url = rtrim((string) $tool->server_url, '/').'/search';
        try {
            $request = Http::acceptJson()->timeout((int) config('ai.timeouts.tool'))->withUserAgent('EduKSX-AI')->withOptions(UrlGuard::options($url));
            $secret = SecretStore::get($tool->secret_reference);
            $response = ($secret !== null ? $request->withToken($secret) : $request)
                ->get($url, ['q' => mb_substr($question, 0, 300), 'format' => 'json', 'language' => 'de-CH', 'safesearch' => 2]);
        } catch (ConnectionException $e) {
            throw new GatewayException('Die Websuche antwortet nicht.', previous: $e);
        }
        if (! $response->successful()) {
            throw new GatewayException('Die Websuche meldet einen Fehler ('.$response->status().').');
        }
        $sources = [];
        foreach ((array) $response->json('results') as $row) {
            $link = is_array($row) ? (string) ($row['url'] ?? '') : '';
            if (! str_starts_with($link, 'https://') || count($sources) >= 5) {
                continue;
            }
            $sources[] = new Source(mb_substr((string) ($row['title'] ?? $link), 0, 200), mb_substr((string) ($row['content'] ?? ''), 0, 1000), (string) parse_url($link, PHP_URL_HOST), mb_substr($link, 0, 1000));
        }

        return $sources;
    }

    /** Verbindung prüfen, ohne eine Suche auszulösen. */
    public function ping(Tool $tool): void
    {
        $url = rtrim((string) $tool->server_url, '/').'/';
        try {
            $status = Http::timeout((int) config('ai.timeouts.tool'))->withOptions(UrlGuard::options($url))->get($url)->status();
        } catch (ConnectionException $e) {
            throw new GatewayException('Keine Verbindung.', previous: $e);
        }
        if ($status >= 400) {
            throw new GatewayException("Die Websuche meldet einen Fehler ({$status}).");
        }
    }
}

<?php

namespace App\Gateway;

use App\Models\EndpointCheck;
use App\Models\InferenceEndpoint;

/** Erreichbarkeit und Antwortzeit eines Betriebsorts messen (AI-F-22). Die GPU-Auslastung bleibt leer: OpenAI-Schnittstellen nennen sie nicht. */
class EndpointMonitor
{
    public function __construct(private readonly ChatClient $client) {}

    public function check(InferenceEndpoint $endpoint): EndpointCheck
    {
        $started = hrtime(true);
        $message = null;
        try {
            $this->client->ping($endpoint);
        } catch (GatewayException $e) {
            $message = mb_substr($e->getMessage(), 0, 300);
        }

        return EndpointCheck::query()->create([
            'inference_endpoint_id' => $endpoint->id, 'checked_at' => now(), 'is_reachable' => $message === null,
            'latency_ms' => $message === null ? (int) ((hrtime(true) - $started) / 1_000_000) : null, 'message' => $message,
        ]);
    }
}

<?php

namespace App\Console\Commands;

use App\Gateway\EndpointMonitor;
use App\Models\InferenceEndpoint;
use Illuminate\Console\Command;

class CheckEndpointsCommand extends Command
{
    protected $signature = 'ai:betriebsorte-pruefen';

    protected $description = 'Erreichbarkeit und Antwortzeit der aktiven Betriebsorte messen';

    public function handle(EndpointMonitor $monitor): int
    {
        foreach (InferenceEndpoint::query()->where('is_active', true)->get() as $endpoint) {
            $check = $monitor->check($endpoint);
            $this->line($endpoint->name.': '.($check->is_reachable ? $check->latency_ms.' ms' : $check->message));
        }

        return self::SUCCESS;
    }
}

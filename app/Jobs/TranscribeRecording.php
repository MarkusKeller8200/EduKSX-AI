<?php

namespace App\Jobs;

use App\Gateway\GatewayException;
use App\Models\Transcription;
use App\Support\Organization;
use App\Transcription\Transcriber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Aufnahme im Hintergrund umwandeln (#18). Der Auftrag enthält nur IDs. */
class TranscribeRecording implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public bool $failOnTimeout = true;

    public function __construct(public readonly string $organizationId, public readonly string $transcriptionId) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(Transcriber $transcriber): void
    {
        Organization::run($this->organizationId, fn () => $transcriber->run($this->transcriptionId));
    }

    public function failed(?Throwable $e): void
    {
        Organization::run($this->organizationId, function () use ($e): void {
            $entry = Transcription::query()->find($this->transcriptionId);
            if ($entry !== null && $entry->status !== 'done') {
                Transcriber::fail($entry, ($e instanceof GatewayException ? $e->getMessage() : 'Die Umwandlung ist fehlgeschlagen.').' Die Aufnahme ist gelöscht. Bitte laden Sie sie später nochmals hoch.');
            }
        });
    }
}

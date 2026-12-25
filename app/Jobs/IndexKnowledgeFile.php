<?php

namespace App\Jobs;

use App\Knowledge\KnowledgeIndex;
use App\Models\KnowledgeFile;
use App\Support\Organization;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Datei im Hintergrund indexieren (AI-F-08). Der Auftrag enthält nur IDs. */
class IndexKnowledgeFile implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public bool $failOnTimeout = true;

    public function __construct(public readonly string $organizationId, public readonly string $fileId, public readonly ?string $providerId = null) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(KnowledgeIndex $index): void
    {
        Organization::run($this->organizationId, function () use ($index): void {
            $file = KnowledgeFile::query()->with('collection')->find($this->fileId);
            if ($file !== null) {
                $index->build($file, $this->providerId);
            }
        });
    }

    public function failed(?Throwable $e): void
    {
        Organization::run($this->organizationId, fn (): int => KnowledgeFile::query()->whereKey($this->fileId)->toBase()->update(['index_status' => 'failed']));
    }
}

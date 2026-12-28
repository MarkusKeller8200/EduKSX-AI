<?php

namespace App\Knowledge;

use App\Chat\PersonalDataCheck;
use App\Gateway\ChatClient;
use App\Gateway\Gateway;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeFile;
use App\Support\EncryptedFiles;
use App\Support\Organization;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Baut den Suchindex einer Datei auf: Text lesen, zerlegen, einbetten, verschlüsselt ablegen. */
class KnowledgeIndex
{
    private const BATCH = 32;

    public function __construct(private readonly Gateway $gateway, private readonly ChatClient $client) {}

    /** @param string|null $providerId Anbieter, den die Person beim Hochladen gesehen hat; ohne ihn nur intern */
    public function build(KnowledgeFile $file, ?string $providerId = null): void
    {
        $file->forceFill(['index_status' => 'indexing'])->save();
        $path = (string) tempnam(sys_get_temp_dir(), 'ai');
        try {
            file_put_contents($path, EncryptedFiles::read($file->storage_key));
            $chunks = Chunker::split(TextExtractor::extract($path, $file->mime_type));
        } finally {
            @unlink($path);
        }
        // Ohne freigegebenes Einbettungsmodell bleibt die Stichwortsuche; «Neu indexieren» ergänzt die Vektoren später
        $level = $file->collection->protection_level;
        $route = $this->gateway->embedding($level, $providerId);
        $recorded = $route === null || $route->endpoint->isInternal();
        $rows = [];
        foreach (array_chunk($chunks, self::BATCH) as $batch) {
            // Abschnitte mit möglichen Personendaten über der Stufe der Sammlung kommen bei einem Anbieter nicht in den Suchindex
            $texts = $route === null ? [] : array_filter(array_column($batch, 'text'), fn (string $text): bool => $route->endpoint->isInternal() || PersonalDataCheck::inspect($text, $level) === null);
            if (! $recorded && $texts !== []) {
                // vor dem Senden: Der Nachweis gilt auch, wenn der Anbieter danach nicht antwortet (Auflage 22)
                SecurityLog::step('knowledge.sent_to_provider', ['type' => 'knowledge_file', 'id' => $file->id], 'ok', $file->organization_id, [
                    'endpoint_id' => $route->inference_endpoint_id, 'endpoint' => $route->endpoint->label(), 'level' => $level->value,
                ]);
                $recorded = true;
            }
            $vectors = $route !== null && $texts !== [] ? array_combine(array_keys($texts), $this->client->embed($route, array_values($texts))) : [];
            foreach ($batch as $i => $chunk) {
                $rows[] = [
                    'id' => (string) Str::uuid7(), 'organization_id' => Organization::id(), 'knowledge_file_id' => $file->id, 'position' => count($rows) + 1,
                    'location_label' => mb_substr($chunk['label'], 0, 100), 'content' => Crypt::encryptString($chunk['text']),
                    'embedding_model_id' => isset($vectors[$i]) ? $route->model_id : null,
                    'embedding' => isset($vectors[$i]) ? Crypt::encryptString(self::pack($vectors[$i])) : null,
                ];
            }
        }
        DB::transaction(function () use ($file, $rows): void {
            $file->chunks()->delete();
            foreach (array_chunk($rows, 100) as $part) {
                KnowledgeChunk::query()->insert($part);
            }
            $file->forceFill(['index_status' => $rows === [] ? 'no_text' : 'indexed', 'chunk_count' => count($rows), 'indexed_at' => now()])->save();
        });
    }

    /** @param list<float> $vector auf Länge 1 gebracht: Das Skalarprodukt ist dann die Ähnlichkeit */
    public static function pack(array $vector): string
    {
        $norm = sqrt(array_sum(array_map(fn (float $v): float => $v * $v, $vector))) ?: 1.0;

        return base64_encode(pack('g*', ...array_map(fn (float $v): float => $v / $norm, $vector)));
    }

    /** @return list<float> */
    public static function unpack(string $packed): array
    {
        return array_values(unpack('g*', (string) base64_decode($packed, true)) ?: []);
    }
}

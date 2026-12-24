<?php

namespace App\Knowledge;

use App\Chat\Source;
use App\Enums\ProtectionLevel;
use App\Gateway\ChatClient;
use App\Gateway\Gateway;
use App\Gateway\GatewayException;
use App\Models\KnowledgeChunk;
use Illuminate\Support\Facades\Log;

/**
 * Suche in Wissenssammlungen: Ähnlichkeit der Vektoren und Stichwörter zusammen, sonst nur Stichwörter. Texte und Vektoren
 * liegen verschlüsselt in PostgreSQL und werden zum Vergleich im Speicher gelesen. Das trägt einige Tausend Abschnitte je
 * Anfrage; für grössere Bestände ist pgvector vorgesehen (AI7, ZU PRÜFEN).
 */
class KnowledgeSearch
{
    private const STOP_WORDS = ['aber', 'alle', 'auch', 'dass', 'dein', 'deine', 'denn', 'diese', 'dieser', 'dieses', 'eine', 'einem', 'einen', 'einer', 'eines', 'gibt', 'haben', 'ihre', 'kann', 'können', 'mein', 'meine', 'muss', 'nach', 'nicht', 'oder', 'sind', 'soll', 'über', 'unsere', 'wann', 'warum', 'welche', 'welcher', 'welches', 'wenn', 'werden', 'wird', 'wurde', 'zwischen'];

    public function __construct(private readonly Gateway $gateway, private readonly ChatClient $client) {}

    /**
     * @param  list<string>  $collectionIds
     * @return list<Source>
     */
    public function search(array $collectionIds, string $question, ProtectionLevel $level): array
    {
        if ($collectionIds === []) {
            return [];
        }
        $words = self::words($question);
        [$vector, $modelId] = $this->vector($question, $level);
        $found = [];
        $documents = 0;
        $frequency = array_fill_keys($words, 0);
        $chunks = KnowledgeChunk::query()->select(['id', 'knowledge_file_id', 'location_label', 'content', 'embedding', 'embedding_model_id'])
            ->whereHas('file', fn ($q) => $q->whereIn('knowledge_collection_id', $collectionIds)->where('index_status', 'indexed'));
        foreach ($chunks->lazyById(500) as $chunk) {
            $documents++;
            $text = mb_strtolower($chunk->content);
            $hits = [];
            foreach ($words as $word) {
                $count = substr_count($text, $word);
                if ($count > 0) {
                    $hits[$word] = $count;
                    $frequency[$word]++;
                }
            }
            $similarity = $vector !== null && $chunk->embedding !== null && $chunk->embedding_model_id === $modelId
                ? self::dot($vector, KnowledgeIndex::unpack($chunk->embedding)) : 0.0;
            if ($hits !== [] || $similarity > 0.3) {
                $found[] = ['chunk' => $chunk, 'hits' => $hits, 'similarity' => $similarity];
            }
        }
        $best = max(1.0, ...array_values(array_map(fn (int $n): float => $n > 0 ? log(1 + $documents / $n) : 0.0, $frequency)) ?: [1.0]);
        foreach ($found as $i => $row) {
            $score = 0.0;
            foreach ($row['hits'] as $word => $count) {
                $score += log(1 + $documents / $frequency[$word]) * ($count / ($count + 1.0));
            }
            $found[$i]['score'] = $row['similarity'] + 0.5 * min(1.0, $score / ($best * max(1, count($words))) * 2);
        }
        usort($found, fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $top = array_slice(array_filter($found, fn (array $r): bool => $r['score'] >= 0.15), 0, (int) config('ai.limits.knowledge_results'));
        KnowledgeChunk::query()->getModel()->newCollection(array_column($top, 'chunk'))->load('file');

        return array_map(fn (array $r): Source => new Source($r['chunk']->file->file_name, $r['chunk']->content, $r['chunk']->location_label, null, $r['chunk']->id), $top);
    }

    /** @return array{0: list<float>|null, 1: string|null} */
    private function vector(string $question, ProtectionLevel $level): array
    {
        $route = $this->gateway->embedding($level);
        if ($route === null) {
            return [null, null];
        }
        try {
            return [KnowledgeIndex::unpack(KnowledgeIndex::pack($this->client->embed($route, [mb_substr($question, 0, 2000)])[0])), $route->model_id];
        } catch (GatewayException) {
            Log::warning('ai.embedding_failed', ['endpoint_id' => $route->inference_endpoint_id]);

            return [null, null];   // Stichwörter genügen für eine Antwort
        }
    }

    /** @return list<string> Wortstämme (grob): lange Wörter ohne die letzten Buchstaben, damit Beugungen treffen */
    private static function words(string $text): array
    {
        preg_match_all('/[\p{L}\d]{4,}/u', mb_strtolower($text), $found);
        $words = array_diff($found[0], self::STOP_WORDS);

        return array_values(array_unique(array_map(fn (string $w): string => mb_strlen($w) > 6 ? mb_substr($w, 0, -2) : $w, $words)));
    }

    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    private static function dot(array $a, array $b): float
    {
        if (count($a) !== count($b)) {
            return 0.0;
        }
        $sum = 0.0;
        foreach ($a as $i => $value) {
            $sum += $value * $b[$i];
        }

        return $sum;
    }
}

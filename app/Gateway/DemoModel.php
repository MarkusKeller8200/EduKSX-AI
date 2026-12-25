<?php

namespace App\Gateway;

use Closure;

/**
 * Simuliertes Modell der Vorführung: antwortet mit festen Texten, damit sich alle Abläufe ohne KI-Server zeigen lassen.
 * Jede Antwort sagt, dass sie simuliert ist. Der Vektor zählt Wortanfänge und genügt für die Suche in Demo-Dokumenten.
 */
class DemoModel
{
    private const DIMENSIONS = 256;

    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  Closure(string): void  $onDelta
     * @param  Closure(): bool  $stopped
     */
    public function stream(array $messages, Closure $onDelta, Closure $stopped): ChatResult
    {
        $result = new ChatResult;
        $text = $this->answer($messages);
        foreach (preg_split('/(?<=\s)/u', $text) ?: [] as $word) {
            if ($stopped()) {
                $result->finish = 'stopped';
                break;
            }
            $result->content .= $word;
            $onDelta($word);
            if (! app()->runningUnitTests()) {
                usleep(25_000);
            }
        }
        $result->inputTokens = (int) ceil(mb_strlen((string) json_encode($messages)) / 4);
        $result->outputTokens = (int) ceil(mb_strlen($result->content) / 4);

        return $result;
    }

    /** @param list<array<string, mixed>> $messages */
    private function answer(array $messages): string
    {
        $last = $messages[count($messages) - 1]['content'] ?? '';
        $question = is_array($last) ? (string) ($last[0]['text'] ?? '') : (string) $last;
        $note = "\n\n*Simulierte Antwort der Vorführung. Für echte Antworten verbindet die Administration unter «Betriebsorte» einen KI-Server.*";

        if (preg_match_all('/<quelle nr="(\d+)"[^>]*>\n(.*?)\n<\/quelle/su', $question, $found, PREG_SET_ORDER) > 0) {
            $points = array_map(fn (array $m): string => '- '.mb_strimwidth(preg_replace('/\s+/u', ' ', trim(preg_replace('/^#+\s*/m', '', $m[2]) ?? '')) ?? '', 0, 220, ' …').' ['.$m[1].']', array_slice($found, 0, 3));

            return "Dazu steht in den Dokumenten:\n\n".implode("\n", $points)."\n\nPrüfen Sie die Stellen in den Quellen, bevor Sie die Angaben weiterverwenden.".$note;
        }
        $lower = mb_strtolower($question);

        return match (true) {
            str_contains($lower, 'brief') || str_contains($lower, 'eltern') => "**Betreff: Ausflug der Klasse**\n\nLiebe Eltern\n\nAm Donnerstag machen wir einen Ausflug in den Wald. Bitte geben Sie Ihrem Kind Folgendes mit:\n\n- gute Schuhe und Regenschutz\n- Znüni und eine Trinkflasche\n\nWir sind um 15.30 Uhr zurück. Bei Fragen melden Sie sich gerne.\n\nFreundliche Grüsse".$note,
            str_contains($lower, 'tabelle') || str_contains($lower, 'plan') => "Hier ist ein Vorschlag:\n\n| Woche | Thema | Material |\n| --- | --- | --- |\n| 1 | Einstieg und Vorwissen | Bilder, Wortkarten |\n| 2 | Vertiefen in Gruppen | Arbeitsblätter |\n| 3 | Üben und Präsentieren | Plakat |\n\nSoll ich den Plan für eine Lektion ausarbeiten?".$note,
            str_contains($lower, 'zusammenfass') => "**Zusammenfassung**\n\n1. Das Wichtigste steht am Anfang.\n2. Zuständigkeiten und Termine sind geklärt.\n3. Offen ist noch die Finanzierung.".$note,
            default => "Gerne helfe ich weiter. Ein möglicher Weg:\n\n1. Ziel und Publikum festlegen.\n2. Die wichtigsten Punkte sammeln.\n3. Den Text entwerfen und kürzen.\n\nBeschreiben Sie kurz, wofür Sie das Ergebnis brauchen, dann wird der Vorschlag genauer.".$note,
        };
    }

    public function transcribe(): string
    {
        return 'Das ist eine simulierte Transkription der Vorführung, Ihre Aufnahme wurde nicht ausgewertet. Traktandum eins, Ausflug: Wir gehen am Donnerstag in den Wald, bei Regen eine Woche später. Carla bestellt den Bus. Traktandum zwei, Bibliothek: Die neuen Regale kommen im März. Beat klärt, wer beim Einräumen hilft. Nächste Sitzung in zwei Wochen, wieder um vier.';
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embed(array $texts): array
    {
        return array_map(function (string $text): array {
            $vector = array_fill(0, self::DIMENSIONS, 0.0);
            preg_match_all('/[\p{L}\d]{4,}/u', mb_strtolower($text), $words);
            foreach ($words[0] as $word) {
                $vector[crc32(mb_substr($word, 0, 6)) % self::DIMENSIONS] += 1.0;
            }

            return array_values($vector);
        }, $texts);
    }
}

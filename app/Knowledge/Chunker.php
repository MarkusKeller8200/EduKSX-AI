<?php

namespace App\Knowledge;

/** Zerlegt Text in Abschnitte von rund 1200 Zeichen mit etwas Überlappung, möglichst an Absätzen und Satzenden. */
final class Chunker
{
    private const SIZE = 1200;

    private const OVERLAP = 150;

    /**
     * @param  list<array{label: string|null, text: string}>  $parts
     * @return list<array{label: string, text: string}>
     */
    public static function split(array $parts): array
    {
        $chunks = [];
        foreach ($parts as $part) {
            $text = $part['text'];
            $length = mb_strlen($text);
            for ($start = 0; $start < $length;) {
                $piece = mb_substr($text, $start, self::SIZE);
                if ($start + self::SIZE < $length) {
                    $cut = max((int) mb_strrpos($piece, "\n\n"), (int) mb_strrpos($piece, '. ') + 1, (int) mb_strrpos($piece, "\n"));
                    $piece = $cut > self::SIZE / 2 ? mb_substr($piece, 0, $cut) : $piece;
                }
                if (trim($piece) !== '') {
                    $chunks[] = ['label' => $part['label'] ?? 'Abschnitt '.(count($chunks) + 1), 'text' => trim($piece)];
                }
                $end = $start + mb_strlen($piece);
                $start = $end >= $length ? $length : max($start + 1, $end - self::OVERLAP);
            }
        }

        return $chunks;
    }
}

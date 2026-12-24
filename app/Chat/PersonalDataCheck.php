<?php

namespace App\Chat;

use App\Enums\ProtectionLevel;

/**
 * Prüfung auf mögliche Personendaten vor dem Senden (AI-F-06). Sie läuft auf dem Server, speichert nichts und nennt nur
 * die Art des Treffers, nie den Text. Ein Hinweis, keine Garantie: Namen ohne weitere Angaben erkennt sie nicht.
 */
final class PersonalDataCheck
{
    /** Wörter zu besonders schützenswerten Angaben; Anfang des Worts genügt. */
    private const SENSITIVE = [
        'diagnos', 'adhs', 'autis', 'legasthen', 'dyskalkul', 'depress', 'suizid', 'epilep', 'diabet', 'psychiatr', 'psycholog',
        'psychotherap', 'krankheit', 'krankgeschrieben', 'medikament', 'arztzeugnis', 'arztbericht', 'invalid', 'behinderung', 'sonderschul',
        'sonderpädagog', 'sonderpaedagog', 'nachteilsausgleich', 'abklärungsbericht', 'spd-bericht', 'kesb', 'beistandschaft',
        'gefährdungsmeldung', 'sozialhilfe', 'schulausschluss', 'disziplinarverfahren', 'strafverfahren', 'strafregister',
        'konfession', 'religionszugehörigkeit', 'schwanger',
    ];

    /** @return array{level: ProtectionLevel, findings: list<string>}|null empfohlene Stufe und Gründe; null = nichts gefunden */
    public static function inspect(string $text, ProtectionLevel $current): ?array
    {
        $findings = [];
        if (self::hasAhvNumber($text)) {
            $findings[] = 'AHV-Nummer';
        }
        if (preg_match('/\b[\w.+-]+@[\w-]+\.[\w.-]+\b/u', $text) === 1) {
            $findings[] = 'E-Mail-Adresse';
        }
        if (preg_match('/(?<!\d)(?:\+41|0041|0)[\s\/]?(?:\(0\))?\s?[1-9]\d[\s\/.-]?\d{3}[\s.-]?\d{2}[\s.-]?\d{2}(?!\d)/', $text) === 1) {
            $findings[] = 'Telefonnummer';
        }
        if (self::hasBirthDate($text)) {
            $findings[] = 'Geburtsdatum';
        }
        if (preg_match('/\bCH\d{2}(?:\s?[0-9A-Z]{4}){4}\s?[0-9A-Z]\b/', $text) === 1) {
            $findings[] = 'Kontonummer (IBAN)';
        }
        $level = $findings === [] ? null : ProtectionLevel::Confidential;
        if (preg_match('/(?<!\p{L})(?:'.implode('|', self::SENSITIVE).')/iu', $text) === 1) {
            $findings[] = 'Angaben zu Gesundheit, Sonderpädagogik oder Massnahmen';
            $level = ProtectionLevel::Sensitive;
        }

        return $level === null || $current->allows($level) ? null : ['level' => $level, 'findings' => $findings];
    }

    private static function hasAhvNumber(string $text): bool
    {
        preg_match_all('/(?<!\d)756[\s.]?\d{4}[\s.]?\d{4}[\s.]?\d{2}(?!\d)/', $text, $found);
        foreach ($found[0] as $candidate) {
            $digits = array_map(intval(...), str_split(preg_replace('/\D/', '', $candidate) ?? ''));
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += $digits[$i] * ($i % 2 === 0 ? 1 : 3);   // Prüfziffer EAN-13
            }
            if ((10 - $sum % 10) % 10 === $digits[12]) {
                return true;
            }
        }

        return false;
    }

    /** Ein Datum gilt nur mit Bezug zur Geburt als Geburtsdatum, sonst schlägt jeder Termin an. */
    private static function hasBirthDate(string $text): bool
    {
        $date = '(?:\d{1,2}\.\s?(?:\d{1,2}\.\s?|\p{L}+\s)(?:19|20)\d{2}|(?:19|20)\d{2}-\d{2}-\d{2})';

        return preg_match('/(?:geb\.|geboren|geburtsdatum|geburtstag|jahrgang|\*)[^\n]{0,30}?'.$date.'/iu', $text) === 1
            || preg_match('/'.$date.'[^\n]{0,15}?(?:geboren|geburtsdatum)/iu', $text) === 1;
    }
}

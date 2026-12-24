<?php

namespace Tests\Unit;

use App\Chat\PersonalDataCheck;
use App\Enums\ProtectionLevel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** AI-P-05: erfundene Sätze mit und ohne Personendaten. */
class PersonalDataCheckTest extends TestCase
{
    /** @return array<string, array{string, ?string}> */
    public static function sentences(): array
    {
        return [
            'AHV' => ['Die Nummer lautet 756.9217.0769.85.', 'confidential'],
            'AHV ohne Punkte' => ['756 9217 0769 85', 'confidential'],
            'AHV mit falscher Prüfziffer' => ['Die Nummer lautet 756.9217.0769.84.', null],
            'E-Mail' => ['Schreibe an nina.muster@familie.example', 'confidential'],
            'Telefon' => ['Erreichbar unter 079 123 45 67', 'confidential'],
            'Telefon international' => ['Erreichbar unter +41 44 123 45 67', 'confidential'],
            'Geburtsdatum' => ['Nina, geboren am 3. Mai 2013, wechselt die Klasse.', 'confidential'],
            'Geburtsdatum kurz' => ['Tim, geb. 03.05.2013', 'confidential'],
            'IBAN' => ['CH93 0076 2011 6238 5295 7', 'confidential'],
            'Diagnose' => ['Bei Tim wurde ADHS festgestellt.', 'sensitive'],
            'Nachteilsausgleich' => ['Entwurf für den Nachteilsausgleich von Lea', 'sensitive'],
            'Termin' => ['Der Elternabend ist am 12.03.2027 um 19.30 Uhr.', null],
            'Allgemein' => ['Erkläre den Dreisatz für die 1. Sek mit drei Beispielen.', null],
            'Zahlen' => ['Rechne 0.44 mal 1234567 und runde auf 10000.', null],
            'Datum ohne Geburt' => ['Die Bundesverfassung vom 18. April 1999', null],
        ];
    }

    #[DataProvider('sentences')]
    public function test_sentence(string $text, ?string $expected): void
    {
        $this->assertSame($expected, PersonalDataCheck::inspect($text, ProtectionLevel::Public)['level']->value ?? null);
    }

    public function test_no_hint_when_the_level_is_high_enough(): void
    {
        $this->assertNull(PersonalDataCheck::inspect('Tim, geb. 03.05.2013', ProtectionLevel::Confidential));
        $this->assertNotNull(PersonalDataCheck::inspect('Bei Tim wurde ADHS festgestellt.', ProtectionLevel::Confidential));
    }

    public function test_findings_never_contain_the_text(): void
    {
        $hint = PersonalDataCheck::inspect('nina.muster@familie.example', ProtectionLevel::Public);
        $this->assertSame(['E-Mail-Adresse'], $hint['findings'] ?? null);
    }
}

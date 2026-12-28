<?php

namespace App\Transcription;

use App\Models\AiSetting;

/**
 * Text für Einladung und Ansage einer Sitzung, die aufgenommen wird (#18). Bei jeder Änderung des Inhalts die Version
 * erhöhen: Sie steht bei der Aufnahme und belegt, worüber die Teilnehmenden informiert wurden.
 */
final class MeetingNotice
{
    public const VERSION = '2';

    /** Aussage, die die verantwortliche Person vor dem Hochladen bestätigt. */
    public const CONFIRMATION = 'Alle Teilnehmenden wurden vor der Aufnahme mit diesem Text informiert und haben eingewilligt, auch später Dazugekommene. Für Kinder, die das noch nicht selbst beurteilen können, haben die Eltern eingewilligt.';

    public static function text(string $endpoint, bool $internal, bool $internalOnly): string
    {
        $settings = AiSetting::current();
        $school = $settings->display_name;
        $place = $internal ? 'eigener Server der Schule' : 'externer Anbieter in der Schweiz';
        $days = Transcriber::RETENTION_DAYS;
        $chat = $internalOnly ? 'nur auf dem eigenen Server der Schule' : 'nur auf dem eigenen Server der Schule oder bei einem geprüften Schweizer Anbieter';
        $contact = (string) config('ai.legal.privacy_contact') ?: '[Kontakt eintragen]';

        return <<<TXT
            Wir möchten diese Sitzung aufnehmen, damit eine KI daraus einen Text als Grundlage für das Protokoll erstellt. Zu anderen Zwecken verwenden wir die Aufnahme nicht.

            Verantwortlich: {$school}
            Umwandlung in Text: {$endpoint} ({$place})
            Weiterbearbeitung des Textes mit KI: {$chat}
            Aufnahme: in der Anwendung gelöscht, sobald der Text vorliegt, spätestens nach 24 Stunden; auf dem Aufnahmegerät gleich nach dem Hochladen
            Text: in der Anwendung nach {$days} Tagen gelöscht; sehen kann ihn dort nur die Person, die ihn hochlädt
            Mit KI erstellte Bearbeitungen, zum Beispiel ein Entwurf des Protokolls: in der Anwendung nach {$settings->retention_days} Tagen ohne Änderung gelöscht
            Protokoll: in der Ablage der Schule nach ihren Regeln
            Ausnahme: Ist das Konto der hochladenden Person nach dem Datenschutzrecht eingeschränkt, ruhen diese Fristen, bis die Einschränkung aufgehoben ist. Ein Widerruf gilt trotzdem, dann löscht die Datenschutzstelle.
            Stimmen werden nicht erkannt oder Personen zugeordnet.

            Die Teilnahme an der Aufnahme ist freiwillig. Wer nicht einverstanden ist, hat keine Nachteile: Dann nehmen wir nicht auf und schreiben das Protokoll von Hand. Die Einwilligung lässt sich jederzeit widerrufen, dann löschen wir Aufnahme, Text und Bearbeitungen in der Anwendung sofort und Kopien ausserhalb, soweit wir sie erreichen. In Sicherungen bleiben sie, bis diese überschrieben sind.

            Widerruf und Fragen: [Name der protokollführenden Person], Datenschutz: {$contact}
            TXT;
    }
}

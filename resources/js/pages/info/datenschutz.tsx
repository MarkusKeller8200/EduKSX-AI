import { Alert, Prose } from '@eduksx/ui';
import Page from '@/components/page';

export type Legal = {
    operator: string;
    contact: string;
    privacy_contact: string;
};

export default function PrivacyNotice({
    retentionDays,
    legal,
}: {
    retentionDays: number;
    legal: Legal;
}) {
    return (
        <Page
            title="Datenschutz"
            description="Welche Daten EduKSX-AI bearbeitet, wozu und wie lange"
        >
            {!legal.operator || !legal.privacy_contact ? (
                <Alert variant="warning" title="Noch nicht vollständig">
                    Die Schule ergänzt vor dem Betrieb die verantwortliche
                    Stelle und den Kontakt für Datenschutzfragen.
                </Alert>
            ) : null}
            <Prose>
                <h2>Verantwortlich</h2>
                <p>
                    {legal.operator || 'Noch nicht angegeben.'}
                    {legal.privacy_contact
                        ? ` Kontakt für Datenschutzfragen: ${legal.privacy_contact}`
                        : ''}
                </p>
                <h2>Welche Daten</h2>
                <ul>
                    <li>
                        <strong>Konto:</strong> Name, E-Mail, Rolle, Gruppen und
                        der Tag der letzten Aktivität.
                    </li>
                    <li>
                        <strong>Unterhaltungen:</strong> Fragen, Antworten,
                        Anhänge und Rückmeldungen. Sie sind verschlüsselt
                        gespeichert.
                    </li>
                    <li>
                        <strong>Transkriptionen:</strong> Aufnahmen eigener
                        Diktate und Sitzungen, der daraus erstellte Text und bei
                        Sitzungen, wann die Einwilligung der Teilnehmenden
                        bestätigt wurde, ohne ihre Namen. Aufnahme und Text sind
                        verschlüsselt gespeichert. Stimmen werden nicht erkannt
                        oder Personen zugeordnet.
                    </li>
                    <li>
                        <strong>Wissen:</strong> Dateien, die jemand in eine
                        Sammlung lädt, und der daraus erstellte Suchindex. Er
                        entsteht auf dem eigenen Server oder bei einem
                        freigegebenen Schweizer Anbieter, je nach Schutzstufe.
                        Die Sammlung nennt den Anbieter vor dem Hochladen. Ihre
                        Frage und die gefundenen Abschnitte gehen an den Ort,
                        der die Antwort schreibt.
                    </li>
                    <li>
                        <strong>Nutzung:</strong> Zeitpunkt, Modell,
                        Schutzstufe, Anzahl Tokens und Dauer. Ohne Person und
                        ohne Inhalt, falls die Schule das Zählen eingeschaltet
                        hat.
                    </li>
                    <li>
                        <strong>Nutzungslimit:</strong> Gilt für Sie ein Limit,
                        zählt EduKSX-AI Ihre Tokens je Viertelstunde, ohne
                        Inhalt. Nach höchstens 26 Stunden sind die Zahlen
                        gelöscht. Nur Sie sehen sie, unter «Meine Daten».
                    </li>
                </ul>
                <h2>Wer sieht was</h2>
                <p>
                    Unterhaltungen und Transkriptionen sieht nur die Person, der
                    sie gehören. EduKSX-AI hat für die Administration keine
                    Ansicht fremder Unterhaltungen. Wer den Server betreibt, hat
                    technisch Zugriff auf Datenbank und Schlüssel und untersteht
                    dem Amtsgeheimnis und dem Vertrag.
                </p>
                <h2>Wohin die Daten gehen</h2>
                <p>
                    Eine Frage geht an den Betriebsort des gewählten Modells.
                    Die Schule legt für jeden Ort fest, bis zu welcher
                    Schutzstufe er zulässig ist. «Besonders schützenswert» läuft
                    nur auf dem internen Server. Dazu gehören immer Aufnahmen
                    von Gesprächen über einzelne Personen. Die Websuche gibt den
                    Suchtext an den eingetragenen Suchdienst weiter und ist nur
                    in der Stufe «Öffentlich» möglich.
                </p>
                <h2>Wie lange</h2>
                <p>
                    Unterhaltungen werden nach {retentionDays} Tagen ohne
                    Änderung mit ihren Anhängen gelöscht. Angeheftete bleiben
                    höchstens ein Jahr nach der letzten Nachricht. Die Liste
                    zeigt das Datum 30 Tage vorher. Von Ihnen gelöschte
                    Unterhaltungen sind sofort weg und lassen sich nicht
                    wiederherstellen. Sicherungskopien folgen der Frist des
                    Betriebs.
                </p>
                <p>
                    Aufnahmen werden gelöscht, sobald der Text vorliegt,
                    spätestens nach 24 Stunden. Der Text wird nach 30 Tagen
                    gelöscht. Unterhaltungen, die daraus entstehen, folgen der
                    Frist oben und lassen sich nicht anheften. Ist die
                    Bearbeitung eines Kontos eingeschränkt, ruhen alle Fristen.
                    Widerruft jemand die Einwilligung zu einer Sitzung, löscht
                    die Datenschutzstelle die Aufnahme und alles daraus
                    trotzdem.
                </p>
                <h2>Einwilligung bei Sitzungen</h2>
                <p>
                    Eine Sitzung darf nur aufgenommen werden, wenn alle
                    Teilnehmenden vorher informiert wurden und eingewilligt
                    haben. Das ist freiwillig und lässt sich jederzeit
                    widerrufen. Wenden Sie sich dafür an die Person, die das
                    Protokoll führt, oder an die Datenschutzstelle.
                </p>
                <h2>Cookies</h2>
                <p>
                    EduKSX-AI setzt nur Cookies für die Anmeldung und den Schutz
                    vor gefälschten Anfragen. Darstellung und Breite speichert
                    der Browser auf Ihrem Gerät. Es gibt keine Analyse und keine
                    Dienste Dritter im Browser.
                </p>
                <h2>Ihre Rechte</h2>
                <p>
                    Sie können Auskunft, Berichtigung, Löschung und die
                    Einschränkung der Bearbeitung verlangen. Ihre Daten laden
                    Sie unter «Meine Daten» selbst herunter. Grundlage ist das
                    Gesetz über die Information und den Datenschutz (IDG) des
                    Kantons Zürich.
                </p>
            </Prose>
        </Page>
    );
}

import { Link } from '@inertiajs/react';
import { Prose } from '@eduksx/ui';
import Page from '@/components/page';
import { LEVEL_HINT, LEVEL_LABEL, LEVELS } from '@/lib/labels';

export default function Help() {
    return (
        <Page title="Hilfe" description="Die wichtigsten Schritte">
            <Prose>
                <h2>Eine Frage stellen</h2>
                <ol>
                    <li>
                        Wählen Sie die Schutzstufe, die zu Ihren Angaben passt.
                    </li>
                    <li>
                        Schreiben Sie die Frage. Enter sendet, Umschalt und
                        Enter machen eine neue Zeile.
                    </li>
                    <li>
                        Prüfen Sie die Antwort. Ein Modell kann überzeugend
                        klingen und trotzdem falsch liegen.
                    </li>
                </ol>

                <h2>Welche Schutzstufe passt?</h2>
                <dl>
                    {LEVELS.map((level) => (
                        <div key={level} className="mb-3">
                            <dt className="font-semibold">
                                {LEVEL_LABEL[level]}
                            </dt>
                            <dd>{LEVEL_HINT[level]}</dd>
                        </div>
                    ))}
                </dl>
                <p>
                    Je höher die Stufe, desto weniger Modelle und Betriebsorte
                    stehen zur Wahl. Im Zweifel gilt die höhere Stufe. Eine
                    Unterhaltung lässt sich nachträglich nur höher einstufen.
                </p>

                <h2>Eine Aufnahme in Text umwandeln</h2>
                <ol>
                    <li>
                        Bei einer Sitzung: Holen Sie vor der Aufnahme die
                        Einwilligung aller Teilnehmenden ein. Den Text für
                        Einladung und Ansage finden Sie auf der Seite
                        «Transkription».
                    </li>
                    <li>
                        Nehmen Sie auf und laden Sie die Datei hoch. Löschen Sie
                        die Aufnahme danach auf dem Gerät.
                    </li>
                    <li>
                        Prüfen Sie den Text, vor allem Namen und Zahlen. Danach
                        laden Sie ihn herunter oder bearbeiten ihn im Chat
                        weiter.
                    </li>
                </ol>
                <p>
                    Zieht jemand die Einwilligung zurück, löschen Sie die
                    Transkription. Aufnahme, Text und daraus begonnene
                    Unterhaltungen sind dann weg.
                </p>

                <h2>Welches Modell passt?</h2>
                <ul>
                    <li>
                        <strong>Auto:</strong> EduKSX-AI wählt ein Modell, das
                        für die Schutzstufe zulässig ist, zuerst Ihr eigenes
                        Standardmodell. Hängen Sie ein Bild an, kommt ein Modell
                        mit Bildverständnis zum Zug. Der Inhalt Ihrer Frage wird
                        dafür nicht ausgewertet.
                    </li>
                    <li>
                        <strong>Nach Zweck:</strong> zum Beispiel «Denken» für
                        schwierige Aufgaben oder «Schnell» für kurze Fragen.
                    </li>
                    <li>
                        <strong>Bestimmtes Modell:</strong> bleibt für diese
                        Unterhaltung gewählt. Favoriten und Ihr Standardmodell
                        legen Sie unter{' '}
                        <Link href="/konto/modelle">Meine Modelle</Link> fest.
                    </li>
                </ul>

                <h2>Eigene Daten und Nutzungslimit</h2>
                <p>
                    Unter <Link href="/konto/daten">Meine Daten</Link> laden Sie
                    alles herunter, was EduKSX-AI von Ihnen speichert. Hat Ihre
                    Schule ein Nutzungslimit gesetzt, sehen Sie dort auch Ihren
                    Verbrauch. Ist das Limit erreicht, nennt der Chat die Zeit,
                    ab der es weitergeht.
                </p>

                <h2>Dateien, Assistenten und Wissen</h2>
                <ul>
                    <li>
                        <strong>Anhang:</strong> gilt nur für diese
                        Unterhaltung. Möglich sind PDF, Word-Dateien,
                        Textdateien und Bilder. Ein eingescanntes PDF enthält
                        keinen lesbaren Text.
                    </li>
                    <li>
                        <strong>Assistent:</strong> ein gespeicherter Auftrag,
                        zum Beispiel «Elternbrief». Eigene Assistenten legen Sie
                        unter <Link href="/assistenten">Assistenten</Link> an.
                    </li>
                    <li>
                        <strong>Wissen:</strong> Dokumente, in denen EduKSX-AI
                        passende Stellen sucht. Die Quellen stehen unter der
                        Antwort. Sammlungen finden Sie unter{' '}
                        <Link href="/wissen">Wissen</Link>.
                    </li>
                    <li>
                        <strong>Websuche:</strong> nur in der Stufe
                        «Öffentlich», weil die Frage das Haus verlässt.
                    </li>
                </ul>

                <h2>Wenn etwas nicht geht</h2>
                <ul>
                    <li>
                        <strong>Das Modell ist nicht wählbar:</strong> Es ist
                        für diese Schutzstufe oder für Ihre Gruppe nicht
                        freigegeben. Der Grund steht beim Modell.
                    </li>
                    <li>
                        <strong>Die Antwort bricht ab:</strong> Erzeugen Sie sie
                        neu. Bleibt der Fehler, melden Sie ihn der
                        Administration.
                    </li>
                    <li>
                        <strong>Eine Unterhaltung fehlt:</strong> Sie wurde nach
                        Ablauf der Frist gelöscht. Angeheftete Unterhaltungen
                        bleiben bis ein Jahr nach der letzten Nachricht.
                    </li>
                </ul>
            </Prose>
        </Page>
    );
}

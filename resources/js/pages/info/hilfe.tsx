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
                        für diese Schutzstufe nicht freigegeben. Der Grund steht
                        beim Modell.
                    </li>
                    <li>
                        <strong>Die Antwort bricht ab:</strong> Erzeugen Sie sie
                        neu. Bleibt der Fehler, melden Sie ihn der
                        Administration.
                    </li>
                    <li>
                        <strong>Eine Unterhaltung fehlt:</strong> Sie wurde nach
                        Ablauf der Frist gelöscht. Angeheftete Unterhaltungen
                        bleiben.
                    </li>
                </ul>
            </Prose>
        </Page>
    );
}

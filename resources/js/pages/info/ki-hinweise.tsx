import { Prose } from '@eduksx/ui';
import Page from '@/components/page';

export default function AiNotes() {
    return (
        <Page
            title="KI-Hinweise"
            description="Was die Modelle können, was nicht, und wer entscheidet"
        >
            <Prose>
                <h2>Antworten kommen von einem Sprachmodell</h2>
                <p>
                    Ein Sprachmodell setzt Text Wort für Wort zusammen. Es prüft
                    nicht, ob der Inhalt stimmt. Bei jeder Antwort stehen das
                    Modell und der Ort, an dem es gerechnet hat.
                </p>
                <h2>Sie entscheiden</h2>
                <ul>
                    <li>
                        Prüfen Sie Zahlen, Namen, Zitate und Rechtliches an der
                        Quelle.
                    </li>
                    <li>
                        Verwenden Sie Antworten nie allein für Noten,
                        Laufbahnentscheide oder Massnahmen gegenüber einer
                        Person.
                    </li>
                    <li>
                        Sagen Sie es, wenn ein Text im Wesentlichen von einer KI
                        stammt.
                    </li>
                </ul>
                <h2>Verzerrungen</h2>
                <p>
                    Modelle lernen aus vorhandenen Texten und übernehmen deren
                    Vorurteile. Achten Sie besonders auf Aussagen über Herkunft,
                    Geschlecht, Religion und Behinderung.
                </p>
                <h2>Training</h2>
                <p>
                    EduKSX-AI trainiert keine Modelle mit Ihren Eingaben. Bei
                    einem externen Anbieter muss der Vertrag das ebenfalls
                    ausschliessen, bevor die Schule ihn freigibt.
                </p>
            </Prose>
        </Page>
    );
}

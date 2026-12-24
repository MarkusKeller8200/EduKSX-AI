import { Link } from '@inertiajs/react';
import { Prose } from '@eduksx/ui';
import Page from '@/components/page';

export default function Developer({ repository }: { repository: string }) {
    return (
        <Page
            title="Entwicklung"
            description="Schnittstelle, Quellcode und Grundlagen"
        >
            <Prose>
                <ul>
                    <li>
                        <Link href="/api/docs">Beschreibung der API</Link>
                    </li>
                    <li>
                        <a href="/openapi/ai-v1.json">OpenAPI-Datei</a>
                    </li>
                    <li>
                        <a href={repository} rel="noreferrer">
                            Quellcode auf GitHub
                        </a>
                    </li>
                    <li>
                        <Link href="/versionen">Versionen</Link>
                    </li>
                </ul>
                <h2>Aufbau</h2>
                <p>
                    Laravel mit React, die Bausteine aus EduKSX-UI und die
                    gemeinsamen Funktionen aus EduKSX-Core. Alle Anfragen an
                    Modelle laufen über ein Gateway auf dem Server. Es prüft
                    Schutzstufe, Freigabe und Vertrag vor jedem Aufruf. Der
                    Browser spricht nie direkt mit einem Modell.
                </p>
                <h2>Eigene Modelle anbinden</h2>
                <p>
                    Jeder Server mit einer zu OpenAI kompatiblen Schnittstelle
                    lässt sich als Betriebsort eintragen, zum Beispiel vLLM oder
                    Ollama. Interne Adressen gibt der Betrieb in{' '}
                    <code>AI_INTERNAL_HOSTS</code> frei.
                </p>
            </Prose>
        </Page>
    );
}

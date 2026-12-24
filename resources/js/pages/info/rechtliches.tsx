import { Link } from '@inertiajs/react';
import { Prose } from '@eduksx/ui';
import Page from '@/components/page';

export default function LegalNotes({ repository }: { repository: string }) {
    return (
        <Page title="Rechtliches">
            <Prose>
                <ul>
                    <li>
                        <Link href="/impressum">Impressum</Link>
                    </li>
                    <li>
                        <Link href="/datenschutz">Datenschutz</Link>
                    </li>
                    <li>
                        <Link href="/ki-hinweise">KI-Hinweise</Link>
                    </li>
                </ul>
                <h2>Grundlagen im Kanton Zürich</h2>
                <ul>
                    <li>
                        Gesetz über die Information und den Datenschutz (IDG)
                    </li>
                    <li>
                        Verordnung über die Information und den Datenschutz
                        (IDV)
                    </li>
                    <li>Volksschulgesetz (VSG)</li>
                </ul>
                <h2>Lizenzen</h2>
                <p>
                    EduKSX-AI steht unter der AGPL-3.0. Der Quellcode liegt auf{' '}
                    <a href={repository} rel="noreferrer">
                        GitHub
                    </a>
                    . Jedes Modell hat eine eigene Lizenz; die Administration
                    trägt sie beim Modell ein und prüft sie vor dem Einschalten.
                </p>
            </Prose>
        </Page>
    );
}

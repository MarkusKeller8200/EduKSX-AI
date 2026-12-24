import { Alert, Prose } from '@eduksx/ui';
import Page from '@/components/page';
import type { Legal } from '@/pages/info/datenschutz';

export default function Imprint({ legal }: { legal: Legal }) {
    return (
        <Page title="Impressum">
            {!legal.operator || !legal.contact ? (
                <Alert variant="warning" title="Noch nicht vollständig">
                    Die Schule ergänzt vor dem Betrieb Betreiberin und Kontakt.
                </Alert>
            ) : null}
            <Prose>
                <h2>Betreiberin</h2>
                <p>{legal.operator || 'Noch nicht angegeben.'}</p>
                <h2>Kontakt</h2>
                <p>{legal.contact || 'Noch nicht angegeben.'}</p>
                <h2>Software</h2>
                <p>
                    EduKSX-AI ist ein Modul von EduKSX und steht unter der
                    Lizenz AGPL-3.0.
                </p>
            </Prose>
        </Page>
    );
}

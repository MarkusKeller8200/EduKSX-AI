import Page, { LinkButton } from '@/components/page';

const TEXT: Record<number, [title: string, text: string]> = {
    403: [
        'Kein Zugriff',
        'Ihre Rolle erlaubt diese Seite nicht. Die Administration kann die Rechte ändern.',
    ],
    404: [
        'Seite nicht gefunden',
        'Diese Adresse gibt es nicht oder nicht mehr. Gelöschte Unterhaltungen lassen sich nicht wiederherstellen.',
    ],
    419: [
        'Sitzung abgelaufen',
        'Laden Sie die Seite neu und versuchen Sie es noch einmal.',
    ],
    429: [
        'Zu viele Anfragen',
        'Warten Sie eine Minute und versuchen Sie es noch einmal.',
    ],
    503: [
        'Wartung',
        'EduKSX-AI wird gerade aktualisiert. Versuchen Sie es in einigen Minuten noch einmal.',
    ],
};

export default function ErrorPage({ status }: { status: number }) {
    const [title, text] = TEXT[status] ?? [
        'Etwas ist schiefgelaufen',
        'Der Fehler liegt bei uns. Versuchen Sie es noch einmal oder melden Sie ihn der Administration.',
    ];

    return (
        <Page title={title} description={`Fehler ${status}`}>
            <p className="max-w-prose">{text}</p>
            <div>
                <LinkButton href="/">Zur Startseite</LinkButton>
            </div>
        </Page>
    );
}

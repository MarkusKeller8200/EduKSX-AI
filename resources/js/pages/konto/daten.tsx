import { router } from '@inertiajs/react';
import {
    Alert,
    Button,
    buttonClasses,
    Card,
    CardContent,
    CardHeader,
    MeterBar,
} from '@eduksx/ui';
import { Download } from '@eduksx/ui/lucide';
import Page from '@/components/page';
import { count, formatDateTime, formatNumber } from '@/lib/labels';

type Props = {
    usage: {
        counted: boolean;
        limit: number | null;
        used: number;
        window_hours: number;
        resumes_at: string | null;
        groups: { name: string; resumes_at: string }[];
    };
    fresh: boolean;
    restricted: boolean;
};

export default function MyData({ usage, fresh, restricted }: Props) {
    const hours = count(usage.window_hours, 'Stunde', 'Stunden');

    return (
        <Page
            title="Meine Daten"
            description="Nur Sie sehen diese Seite, auch die Administration nicht."
        >
            {restricted ? (
                <Alert
                    variant="info"
                    title="Bearbeitung Ihres Kontos eingeschränkt"
                >
                    Sie können Ihre Daten lesen und herunterladen, aber nichts
                    ändern und keine Fragen stellen. Auskunft gibt die
                    Datenschutzstelle Ihrer Schule.
                </Alert>
            ) : null}
            <Card>
                <CardHeader title="Nutzung" />
                <CardContent className="flex flex-col gap-4 text-sm">
                    {usage.resumes_at ? (
                        <Alert variant="warning" title="Limit erreicht">
                            Ab {formatDateTime(usage.resumes_at)} können Sie
                            wieder Fragen stellen.
                        </Alert>
                    ) : null}
                    {usage.groups.map((group) => (
                        <Alert
                            key={group.name}
                            variant="warning"
                            title={`Limit der Gruppe «${group.name}» erreicht`}
                        >
                            Es gilt für alle Mitglieder zusammen. Ab{' '}
                            {formatDateTime(group.resumes_at)} geht es weiter.
                        </Alert>
                    ))}
                    {usage.limit !== null ? (
                        <MeterBar
                            label={`Tokens in den letzten ${hours}`}
                            value={usage.used}
                            max={usage.limit}
                            warnAt={80}
                        />
                    ) : null}
                    {usage.limit === null && usage.counted ? (
                        <p>
                            {formatNumber(usage.used)} Tokens in den letzten{' '}
                            {hours}. Für eine Ihrer Gruppen gilt ein gemeinsames
                            Limit.
                        </p>
                    ) : null}
                    <p className="text-muted-foreground">
                        {usage.counted
                            ? `Gezählt wird nur die Menge je Viertelstunde, ohne Inhalte. Nach ${hours} zählt sie nicht mehr und wird innert rund einer Stunde gelöscht. Ein Token entspricht etwa drei bis vier Buchstaben.`
                            : 'Zurzeit gilt für Sie kein Limit. Ihre Nutzung wird nicht gezählt.'}
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader title="Daten herunterladen" />
                <CardContent className="flex flex-col items-start gap-4 text-sm">
                    <p>
                        Sie erhalten ein ZIP mit Ihrem Konto, allen
                        Unterhaltungen und Anhängen sowie Ihren Assistenten und
                        Wissenssammlungen. Die Dateien sind nicht verschlüsselt:
                        Speichern Sie sie nur auf einem geschützten Gerät.
                    </p>
                    {fresh ? (
                        <a
                            href="/konto/daten/export"
                            download
                            className={buttonClasses({ variant: 'default' })}
                        >
                            <Download aria-hidden />
                            Meine Daten herunterladen
                        </a>
                    ) : (
                        <>
                            <p>
                                Zum Herunterladen melden Sie sich neu mit dem
                                zweiten Faktor an. Danach haben Sie zehn Minuten
                                Zeit.
                            </p>
                            <Button
                                variant="outline"
                                onClick={() => router.post('/abmelden')}
                            >
                                Abmelden
                            </Button>
                        </>
                    )}
                </CardContent>
            </Card>
        </Page>
    );
}

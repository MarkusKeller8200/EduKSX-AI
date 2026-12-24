import { Link, router, usePage } from '@inertiajs/react';
import {
    Alert,
    Button,
    buttonClasses,
    Card,
    CardContent,
    CardHeader,
    DeleteButton,
    Spinner,
} from '@eduksx/ui';
import { Download, MessageSquareText } from '@eduksx/ui/lucide';
import { LevelBadge, StatusBadge } from '@/components/badges';
import Page from '@/components/page';
import { formatDate, formatDateTime } from '@/lib/labels';
import { isRunning, KIND, STATUS } from '@/lib/transcription';
import type { TranscriptionSummary } from '@/lib/transcription';
import { usePollWhile } from '@/lib/use-poll-while';
import type { SharedProps } from '@/types/shared';

type Props = {
    transcription: TranscriptionSummary & {
        content: string | null;
        failure_message: string | null;
        model: string | null;
        endpoint: string;
        has_recording: boolean;
        consent_confirmed_at: string | null;
        expires_at: string;
    };
    conversations: { id: string; title: string; last_activity_at: string }[];
};

export default function Transcript({ transcription, conversations }: Props) {
    const can = usePage<SharedProps>().props.auth?.can;
    const running = isRunning(transcription.status);
    const [icon, variant, label] = STATUS[transcription.status];
    const url = `/transkription/${transcription.id}`;
    usePollWhile(running, ['transcription']);

    return (
        <Page
            title={transcription.title}
            description={`${KIND[transcription.recording_kind]} vom ${formatDateTime(transcription.created_at)}`}
            actions={
                <DeleteButton
                    size="default"
                    itemKind="Transkription"
                    itemName={transcription.title}
                    consequence={`Aufnahme, Text und alle daraus begonnenen Unterhaltungen (${conversations.length}) werden endgültig gelöscht. Nicht erreicht werden heruntergeladene Dateien, anderswo eingefügte Texte und Sicherungen, bis diese überschrieben sind.`}
                    onDelete={() => router.delete(url)}
                />
            }
        >
            <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                <LevelBadge level={transcription.protection_level} />
                <StatusBadge icon={icon} variant={variant}>
                    {label}
                </StatusBadge>
                <span>
                    {[transcription.model, transcription.endpoint]
                        .filter(Boolean)
                        .join(', ')}
                </span>
            </div>
            {running ? (
                <Spinner
                    label="Die Aufnahme wird umgewandelt. Sie können die Seite verlassen."
                    showLabel
                />
            ) : null}
            {transcription.failure_message ? (
                <Alert variant="destructive" title="Kein Text entstanden">
                    {transcription.failure_message}
                </Alert>
            ) : null}
            {transcription.status === 'expired' ? (
                <Alert variant="info" title="Text gelöscht">
                    Die Frist von 30 Tagen ist abgelaufen. Der Eintrag bleibt,
                    solange es daraus begonnene Unterhaltungen gibt, damit Sie
                    bei einem Widerruf alles zusammen löschen können.
                </Alert>
            ) : null}
            {transcription.content !== null ? (
                <Card>
                    <CardHeader
                        title="Text"
                        description={`Arbeitskopie, wird am ${formatDate(transcription.expires_at)} gelöscht`}
                    />
                    <CardContent className="flex flex-col gap-4">
                        <Alert variant="warning" title="Bitte prüfen">
                            Die Umwandlung macht Fehler, besonders bei Namen,
                            Zahlen und Mundart. Sie kann auch Sätze erfinden,
                            wenn es still ist. Wer spricht, wird nicht erkannt.
                        </Alert>
                        <p className="max-w-prose wrap-anywhere whitespace-pre-wrap">
                            {transcription.content}
                        </p>
                        <div className="flex flex-wrap gap-2">
                            {can?.['conversations.write'] ? (
                                <Button
                                    icon={<MessageSquareText />}
                                    onClick={() =>
                                        router.post(`${url}/unterhaltung`)
                                    }
                                >
                                    Im Chat weiterbearbeiten
                                </Button>
                            ) : null}
                            <a
                                href={`${url}/text`}
                                download
                                className={buttonClasses({
                                    variant: 'outline',
                                })}
                            >
                                <Download aria-hidden className="size-4" />
                                Herunterladen
                            </a>
                        </div>
                    </CardContent>
                </Card>
            ) : null}
            {conversations.length > 0 ? (
                <section className="flex flex-col gap-2">
                    <h2 className="text-lg font-semibold">
                        Daraus begonnene Unterhaltungen
                    </h2>
                    <ul className="flex flex-col gap-1 text-sm">
                        {conversations.map((entry) => (
                            <li key={entry.id}>
                                <Link
                                    href={`/chat/${entry.id}`}
                                    className="underline underline-offset-4"
                                >
                                    {entry.title}
                                </Link>
                                <span className="text-muted-foreground">
                                    , {formatDateTime(entry.last_activity_at)}
                                </span>
                            </li>
                        ))}
                    </ul>
                </section>
            ) : null}
            {transcription.recording_kind === 'meeting' ? (
                <Alert
                    variant="info"
                    title="Widerruf oder fehlende Einwilligung"
                >
                    {transcription.consent_confirmed_at
                        ? `Sie haben die Einwilligung aller Teilnehmenden am ${formatDateTime(transcription.consent_confirmed_at)} bestätigt. `
                        : ''}
                    Widerruft jemand, löschen Sie hier alles mit «Löschen».
                    Löschen Sie auch Kopien, die Sie heruntergeladen oder
                    weitergegeben haben.
                </Alert>
            ) : null}
        </Page>
    );
}

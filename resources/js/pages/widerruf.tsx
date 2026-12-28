import { router, useForm, usePage } from '@inertiajs/react';
import {
    Alert,
    Button,
    Card,
    CardContent,
    Dialog,
    EmptyState,
} from '@eduksx/ui';
import { Mic, Search, Trash2 } from '@eduksx/ui/lucide';
import { useState } from 'react';
import { TextField } from '@/components/form';
import Page from '@/components/page';
import { count, formatDateTime } from '@/lib/labels';
import type { SharedProps } from '@/types/shared';

type Meeting = {
    id: string;
    uploaded_at: string;
    has_recording: boolean;
    has_text: boolean;
    conversations: number;
};

/** Widerruf einer Einwilligung bei einem eingeschränkten Konto (#33): löschen, ohne Titel oder Text zu sehen. */
export default function Withdrawal({
    restriction,
    date,
    caseRef,
    days,
    fresh,
    meetings,
}: {
    restriction: { id: string; name: string };
    date: string | null;
    caseRef: string | null;
    days: number;
    fresh: boolean;
    meetings: Meeting[] | null;
}) {
    const { errors } = usePage<SharedProps>().props;
    const [day, setDay] = useState(date ?? '');
    const [reference, setReference] = useState(caseRef ?? '');
    const [deleting, setDeleting] = useState<Meeting | null>(null);
    const url = `/einschraenkungen/${restriction.id}/widerruf`;
    const message = errors.session ?? errors.lift ?? errors.case_ref;

    return (
        <Page
            title={`Widerruf zu einer Sitzung von «${restriction.name}»`}
            description="Widerruft eine teilnehmende Person ihre Einwilligung, löschen Sie hier die Aufnahme. Titel und Inhalt sehen Sie nicht. Das Konto bleibt eingeschränkt."
        >
            {message ? (
                <Alert variant="destructive" announce>
                    {message}
                </Alert>
            ) : null}
            {!fresh ? (
                <Alert
                    variant="info"
                    title="Nur suchen"
                    action={
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => router.post('/abmelden')}
                        >
                            Abmelden
                        </Button>
                    }
                >
                    Zum Löschen melden Sie sich neu mit dem zweiten Faktor an.
                    Danach haben Sie zehn Minuten Zeit.
                </Alert>
            ) : null}
            <Card>
                <CardContent>
                    <form
                        noValidate
                        className="flex flex-col items-start gap-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            router.get(
                                url,
                                { datum: day, geschaeft: reference },
                                { preserveState: true },
                            );
                        }}
                    >
                        <TextField
                            id="datum"
                            type="date"
                            label="Datum der Sitzung"
                            hint={`Gesucht wird, was an diesem Tag oder in den ${days} Tagen ab dann hochgeladen wurde. Jede Suche steht im Sicherheitsprotokoll.`}
                            value={day}
                            onChange={setDay}
                            error={errors.datum}
                            required
                        />
                        <TextField
                            id="geschaeft"
                            label="Geschäftsnummer des Widerrufs"
                            hint="Zum Beispiel DS-2026-032, ohne Namen"
                            value={reference}
                            onChange={setReference}
                            error={errors.geschaeft}
                            required
                        />
                        <Button
                            type="submit"
                            icon={<Search />}
                            disabled={day === '' || reference === ''}
                        >
                            Suchen
                        </Button>
                    </form>
                </CardContent>
            </Card>
            {meetings?.length === 0 ? (
                <EmptyState
                    icon={<Mic />}
                    title="Keine Sitzung gefunden"
                    description="Prüfen Sie das Datum. Vielleicht ist die Aufnahme schon gelöscht."
                />
            ) : null}
            {meetings && meetings.length > 0 ? (
                <ul aria-label="Gefundene Sitzungen" className="flex flex-col">
                    {meetings.map((meeting) => {
                        const uploaded = formatDateTime(meeting.uploaded_at);

                        return (
                            <li
                                key={meeting.id}
                                className="flex flex-wrap items-center justify-between gap-3 border-b border-border py-3"
                            >
                                <span>
                                    <span className="block font-medium">
                                        Hochgeladen am {uploaded}
                                    </span>
                                    <span className="block text-sm text-muted-foreground">
                                        {[
                                            meeting.has_recording
                                                ? 'Aufnahme'
                                                : null,
                                            meeting.has_text ? 'Text' : null,
                                            count(
                                                meeting.conversations,
                                                'Unterhaltung',
                                                'Unterhaltungen',
                                            ),
                                        ]
                                            .filter(Boolean)
                                            .join(', ')}
                                    </span>
                                </span>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    icon={<Trash2 />}
                                    disabled={!fresh}
                                    aria-label={`Sitzung vom ${uploaded} löschen`}
                                    onClick={() => setDeleting(meeting)}
                                >
                                    Löschen
                                </Button>
                            </li>
                        );
                    })}
                </ul>
            ) : null}
            {deleting ? (
                <DeleteDialog
                    url={`${url}/${deleting.id}`}
                    caseRef={caseRef ?? ''}
                    uploaded={formatDateTime(deleting.uploaded_at)}
                    onClose={() => setDeleting(null)}
                />
            ) : null}
        </Page>
    );
}

function DeleteDialog({
    url,
    caseRef,
    uploaded,
    onClose,
}: {
    url: string;
    caseRef: string;
    uploaded: string;
    onClose: () => void;
}) {
    const form = useForm({ case_ref: caseRef });

    return (
        <Dialog
            open
            onOpenChange={(open) => !open && onClose()}
            title="Sitzung endgültig löschen?"
            footer={
                <Button
                    variant="destructive"
                    loading={form.processing}
                    onClick={() => form.delete(url, { onError: onClose })}
                >
                    Löschen
                </Button>
            }
        >
            <p className="text-sm">
                Hochgeladen am {uploaded}, Geschäft {caseRef}. Aufnahme, Text
                und alle daraus begonnenen Unterhaltungen werden gelöscht und
                lassen sich nicht wiederherstellen.
            </p>
        </Dialog>
    );
}

import { router, usePage } from '@inertiajs/react';
import {
    Alert,
    AlertDialog,
    Button,
    Card,
    CardContent,
    CardHeader,
    EmptyState,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { LockOpen } from '@eduksx/ui/lucide';
import { useState } from 'react';
import Page from '@/components/page';
import { formatDate, formatDateTime } from '@/lib/labels';
import type { SharedProps } from '@/types/shared';

type LiftRequest = {
    id: string;
    case_ref: string;
    requested_on: string;
    problem: string | null;
};

export default function Lifts({
    requests,
    overdue,
    waitsUntil,
    fresh,
}: {
    requests: LiftRequest[];
    overdue: { id: string; case_ref: string; review_on: string }[];
    waitsUntil: string | null;
    fresh: boolean;
}) {
    const { errors } = usePage<SharedProps>().props;
    const [asking, setAsking] = useState<LiftRequest | null>(null);
    const message = errors.session ?? errors.lift;

    return (
        <Page
            title="Aufhebungen"
            description="Sie bestätigen das Aufheben einer Einschränkung, wenn eine zweite Person mit der Rolle «Datenschutz» fehlt. Wessen Konto es betrifft, sehen Sie hier nicht."
        >
            {message ? (
                <Alert variant="destructive" announce>
                    {message}
                </Alert>
            ) : null}
            {waitsUntil ? (
                <Alert variant="info" title="Ihre Rolle ist neu">
                    Bestätigen können Sie ab {formatDateTime(waitsUntil)}.
                </Alert>
            ) : !fresh ? (
                <Alert
                    variant="info"
                    title="Nur ansehen"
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
                    Zum Bestätigen melden Sie sich neu mit dem zweiten Faktor
                    an. Danach haben Sie zehn Minuten Zeit.
                </Alert>
            ) : null}
            {requests.length === 0 ? (
                <EmptyState
                    icon={<LockOpen />}
                    title="Kein Antrag ist offen"
                    description="Anträge stellt eine Person mit der Rolle «Datenschutz»."
                />
            ) : (
                <Table scrollLabel="Offene Anträge">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Geschäftsnummer</TableHead>
                            <TableHead>Beantragt am</TableHead>
                            <TableHead>
                                <span className="sr-only">Aktionen</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {requests.map((entry) => (
                            <TableRow key={entry.id}>
                                <TableCell className="font-medium">
                                    {entry.case_ref}
                                </TableCell>
                                <TableCell>
                                    {formatDate(entry.requested_on)}
                                </TableCell>
                                <TableCell className="whitespace-normal">
                                    {entry.problem ? (
                                        <p className="min-w-56 text-sm text-muted-foreground">
                                            {entry.problem}
                                        </p>
                                    ) : (
                                        <div className="flex justify-end">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                disabled={
                                                    !fresh ||
                                                    waitsUntil !== null
                                                }
                                                aria-label={`Aufhebung zu ${entry.case_ref} bestätigen`}
                                                onClick={() => setAsking(entry)}
                                            >
                                                Bestätigen
                                            </Button>
                                        </div>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
            {overdue.length > 0 ? (
                <Card>
                    <CardHeader title="Verpasste Überprüfungen" />
                    <CardContent className="flex flex-col gap-2 text-sm">
                        <ul className="list-disc pl-5">
                            {overdue.map((entry) => (
                                <li key={entry.id}>
                                    {entry.case_ref}, fällig seit{' '}
                                    {formatDate(entry.review_on)}
                                </li>
                            ))}
                        </ul>
                        <p className="text-muted-foreground">
                            Seit mehr als 30 Tagen hat niemand geprüft, ob diese
                            Einschränkungen noch nötig sind. Fragen Sie bei den
                            Personen mit der Rolle «Datenschutz» nach.
                        </p>
                    </CardContent>
                </Card>
            ) : null}
            {asking ? (
                <AlertDialog
                    open
                    onOpenChange={(open) => !open && setAsking(null)}
                    title={`Einschränkung zu ${asking.case_ref} aufheben?`}
                    description="Die Person kann danach wieder arbeiten. Auch die Löschfristen gelten wieder: Alte Unterhaltungen werden in der nächsten Nacht gelöscht."
                    confirmLabel="Aufheben"
                    onConfirm={() => {
                        router.put(
                            `/aufhebungen/${asking.id}`,
                            {},
                            { preserveScroll: true },
                        );
                        setAsking(null);
                    }}
                />
            ) : null}
        </Page>
    );
}

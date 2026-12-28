import { router, useForm, usePage } from '@inertiajs/react';
import {
    Alert,
    AlertDialog,
    Button,
    Card,
    CardContent,
    CardHeader,
    Dialog,
    EmptyState,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Ban, Clock, Plus, TriangleAlert } from '@eduksx/ui/lucide';
import { useState } from 'react';
import { StatusBadge } from '@/components/badges';
import { SelectField, TextField, toOptions } from '@/components/form';
import Page from '@/components/page';
import { formatDate, formatDateTime } from '@/lib/labels';
import type { Option, SharedProps } from '@/types/shared';

type Restriction = {
    id: string;
    name: string;
    case_ref: string;
    review_on: string;
    due: boolean;
    lift_requested: boolean;
    may_confirm: boolean;
};
type Person = Option & {
    email: string;
    since: string | null;
    waits_until: string | null;
};
type Step = 'request' | 'confirm' | 'reject';

const QUESTION: Record<Step, { title: string; text: string; action: string }> =
    {
        request: {
            title: 'Aufhebung beantragen für',
            text: 'Die Einschränkung gilt weiter, bis eine zweite Person mit der Rolle «Datenschutz» bestätigt. Gibt es keine, bestätigt das Schulpräsidium. Nach 30 Tagen verfällt der Antrag.',
            action: 'Beantragen',
        },
        confirm: {
            title: 'Einschränkung aufheben für',
            text: 'Die Person kann danach wieder arbeiten. Auch die Löschfristen gelten wieder: Alte Unterhaltungen werden in der nächsten Nacht gelöscht.',
            action: 'Aufheben',
        },
        reject: {
            title: 'Antrag ablehnen für',
            text: 'Die Einschränkung bleibt bestehen.',
            action: 'Ablehnen',
        },
    };

export default function Restrictions({
    restrictions,
    users,
    holders,
    authorities,
    fresh,
}: {
    restrictions: Restriction[];
    users: Option[];
    holders: Person[];
    authorities: Person[];
    fresh: boolean;
}) {
    const { errors } = usePage<SharedProps>().props;
    const [creating, setCreating] = useState(false);
    const [reviewing, setReviewing] = useState<Restriction | null>(null);
    const [asking, setAsking] = useState<{
        step: Step;
        entry: Restriction;
    } | null>(null);
    const create = (
        <Button
            icon={<Plus />}
            disabled={!fresh}
            onClick={() => setCreating(true)}
        >
            Konto einschränken
        </Button>
    );
    const message = errors.session ?? errors.lift;

    return (
        <Page
            title="Eingeschränkte Konten"
            description="Die Daten bleiben gespeichert, werden aber nicht weiter bearbeitet: keine Fragen, keine Änderungen, keine Löschung."
            actions={restrictions.length > 0 ? create : null}
        >
            {message ? (
                <Alert variant="destructive" announce>
                    {message}
                </Alert>
            ) : null}
            {!fresh ? (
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
                    Für Änderungen melden Sie sich neu mit dem zweiten Faktor
                    an. Danach haben Sie zehn Minuten Zeit.
                </Alert>
            ) : null}
            {restrictions.length === 0 ? (
                <EmptyState
                    icon={<Ban />}
                    title="Kein Konto ist eingeschränkt"
                    description="Nötig zum Beispiel, wenn eine Person die Richtigkeit ihrer Daten bestreitet."
                    action={create}
                />
            ) : (
                <Table scrollLabel="Eingeschränkte Konten">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Konto</TableHead>
                            <TableHead>Geschäftsnummer</TableHead>
                            <TableHead>Überprüfung am</TableHead>
                            <TableHead>
                                <span className="sr-only">Aktionen</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {restrictions.map((entry) => (
                            <TableRow key={entry.id}>
                                <TableCell>
                                    <span className="block font-medium">
                                        {entry.name}
                                    </span>
                                    {entry.lift_requested ? (
                                        <StatusBadge icon={Clock}>
                                            Aufhebung beantragt
                                        </StatusBadge>
                                    ) : null}
                                </TableCell>
                                <TableCell>{entry.case_ref}</TableCell>
                                <TableCell>
                                    <span className="block">
                                        {formatDate(entry.review_on)}
                                    </span>
                                    {entry.due ? (
                                        <StatusBadge
                                            icon={TriangleAlert}
                                            variant="warning"
                                        >
                                            Fällig
                                        </StatusBadge>
                                    ) : null}
                                </TableCell>
                                <TableCell>
                                    <div className="flex flex-wrap justify-end gap-2">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            disabled={!fresh}
                                            aria-label={`Überprüfung von «${entry.name}» neu festlegen`}
                                            onClick={() => setReviewing(entry)}
                                        >
                                            Überprüft
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            aria-label={`Widerruf zu einer Sitzung von «${entry.name}» umsetzen`}
                                            onClick={() =>
                                                router.visit(
                                                    `/einschraenkungen/${entry.id}/widerruf`,
                                                )
                                            }
                                        >
                                            Widerruf
                                        </Button>
                                        {(entry.lift_requested
                                            ? ([
                                                  ...(entry.may_confirm
                                                      ? ['confirm']
                                                      : []),
                                                  'reject',
                                              ] as Step[])
                                            : (['request'] as Step[])
                                        ).map((step) => (
                                            <Button
                                                key={step}
                                                size="sm"
                                                variant="outline"
                                                disabled={!fresh}
                                                aria-label={`${QUESTION[step].title} «${entry.name}»`}
                                                onClick={() =>
                                                    setAsking({ step, entry })
                                                }
                                            >
                                                {step === 'request'
                                                    ? 'Aufheben'
                                                    : step === 'confirm'
                                                      ? 'Aufhebung bestätigen'
                                                      : entry.may_confirm
                                                        ? 'Ablehnen'
                                                        : 'Antrag zurückziehen'}
                                            </Button>
                                        ))}
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
            <Card>
                <CardHeader title="Wer aufheben kann" />
                <CardContent className="flex flex-col gap-3 text-sm">
                    <People title="Rolle «Datenschutz»" people={holders} />
                    <People
                        title="Rolle «Schulpräsidium»"
                        people={authorities}
                    />
                    <p className="text-muted-foreground">
                        Zum Aufheben braucht es zwei Personen mit der Rolle
                        «Datenschutz». Fehlt die zweite, bestätigt das
                        Schulpräsidium, aber erst 30 Tage nach der letzten
                        Änderung an dieser Rolle. Steht hier jemand, den Sie
                        nicht erwarten, fragen Sie bei der Schulleitung nach.
                    </p>
                </CardContent>
            </Card>
            {creating ? (
                <CreateDialog
                    users={users}
                    onClose={() => setCreating(false)}
                />
            ) : null}
            {reviewing ? (
                <ReviewDialog
                    entry={reviewing}
                    onClose={() => setReviewing(null)}
                />
            ) : null}
            {asking ? (
                <AlertDialog
                    open
                    onOpenChange={(open) => !open && setAsking(null)}
                    title={`${QUESTION[asking.step].title} «${asking.entry.name}»?`}
                    description={QUESTION[asking.step].text}
                    confirmLabel={QUESTION[asking.step].action}
                    onConfirm={() => {
                        router.put(
                            `/einschraenkungen/${asking.entry.id}/aufhebung`,
                            { step: asking.step },
                            { preserveScroll: true },
                        );
                        setAsking(null);
                    }}
                />
            ) : null}
        </Page>
    );
}

function People({ title, people }: { title: string; people: Person[] }) {
    return (
        <div>
            <h3 className="font-medium">{title}</h3>
            {people.length === 0 ? (
                <p>Niemand</p>
            ) : (
                <ul className="list-disc pl-5">
                    {people.map((person) => (
                        <li key={person.id}>
                            {person.name} ({person.email})
                            {person.since
                                ? `, Konto seit ${formatDateTime(person.since)}`
                                : ''}
                            {person.waits_until
                                ? `, neu: kann ab ${formatDateTime(person.waits_until)} aufheben`
                                : ''}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

const REVIEW_HINT =
    'Höchstens ein Jahr voraus. Die Einschränkung endet nie von selbst.';

function CreateDialog({
    users,
    onClose,
}: {
    users: Option[];
    onClose: () => void;
}) {
    const form = useForm({ user_id: '', case_ref: '', review_on: '' });
    const { data, setData, errors } = form;

    return (
        <Dialog
            open
            onOpenChange={(open) => !open && onClose()}
            title="Konto einschränken"
            footer={
                <Button
                    type="submit"
                    form="einschraenken"
                    loading={form.processing}
                >
                    Einschränken
                </Button>
            }
        >
            <form
                id="einschraenken"
                noValidate
                className="flex flex-col gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post('/einschraenkungen', { onSuccess: onClose });
                }}
            >
                <p className="text-sm text-muted-foreground">
                    Gilt sofort. Zum Aufheben braucht es eine zweite Person.
                </p>
                <SelectField
                    id="user_id"
                    label="Konto"
                    value={data.user_id}
                    onChange={(value) => setData('user_id', value)}
                    error={errors.user_id}
                    empty="Bitte wählen"
                    options={toOptions(users)}
                    required
                />
                <TextField
                    id="case_ref"
                    label="Geschäftsnummer"
                    hint="Zum Beispiel DS-2026-031, ohne Namen und ohne Grund"
                    value={data.case_ref}
                    onChange={(value) => setData('case_ref', value)}
                    error={errors.case_ref}
                    required
                />
                <TextField
                    id="review_on"
                    type="date"
                    label="Überprüfung am"
                    hint={REVIEW_HINT}
                    value={data.review_on}
                    onChange={(value) => setData('review_on', value)}
                    error={errors.review_on}
                    required
                />
            </form>
        </Dialog>
    );
}

function ReviewDialog({
    entry,
    onClose,
}: {
    entry: Restriction;
    onClose: () => void;
}) {
    const form = useForm({ review_on: '' });

    return (
        <Dialog
            open
            onOpenChange={(open) => !open && onClose()}
            title={`Einschränkung von «${entry.name}» überprüft`}
            footer={
                <Button
                    type="submit"
                    form="ueberpruefung"
                    loading={form.processing}
                >
                    Speichern
                </Button>
            }
        >
            <form
                id="ueberpruefung"
                noValidate
                onSubmit={(event) => {
                    event.preventDefault();
                    form.put(`/einschraenkungen/${entry.id}`, {
                        onSuccess: onClose,
                    });
                }}
            >
                <TextField
                    id="review_on"
                    type="date"
                    label="Nächste Überprüfung am"
                    hint={REVIEW_HINT}
                    value={form.data.review_on}
                    onChange={(value) => form.setData('review_on', value)}
                    error={form.errors.review_on}
                    required
                />
            </form>
        </Dialog>
    );
}

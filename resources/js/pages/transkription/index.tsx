import { Link, useForm } from '@inertiajs/react';
import {
    Alert,
    Button,
    Card,
    CardContent,
    CardHeader,
    Checkbox,
    EmptyState,
    ErrorSummary,
    FileDrop,
    ProcessingBadge,
    RadioGroup,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { AudioLines, Copy } from '@eduksx/ui/lucide';
import { useState } from 'react';
import { LevelBadge, StatusBadge } from '@/components/badges';
import Page from '@/components/page';
import { formatDateTime, LEVEL_LABEL, LEVELS } from '@/lib/labels';
import { isRunning, KIND, STATUS } from '@/lib/transcription';
import type { TranscriptionSummary } from '@/lib/transcription';
import { usePollWhile } from '@/lib/use-poll-while';
import type { Level } from '@/types/shared';

type Place = {
    id: string;
    label: string;
    place: 'lokal' | 'schweiz' | 'ausland';
    notice: string;
} | null;

type Props = {
    transcriptions: TranscriptionSummary[];
    mayUpload: boolean;
    mayConfidential: boolean;
    places: Record<Level, Place>;
    confirmation: string;
    noticeVersion: string;
    accept: string;
    maxBytes: number;
    retentionDays: number;
};

const EXAMPLE: Record<'dictation' | 'meeting', Record<Level, string>> = {
    dictation: {
        public: 'Text für die Website, Einladung zum Schulfest',
        internal: 'Notizen zur Unterrichtsplanung, ohne Namen',
        confidential: 'Brief an Eltern, Notiz mit Namen',
        sensitive: 'Gesundheit, Massnahmen, Sonderpädagogik, Lernberichte',
    },
    meeting: {
        public: '',
        internal: 'Planung ohne Personendaten, zum Beispiel Material',
        confidential: 'Teamsitzung, in der Namen fallen',
        sensitive: '',
    },
};

export default function Transcriptions(props: Props) {
    const { transcriptions, mayUpload, retentionDays } = props;
    usePollWhile(
        transcriptions.some((entry) => isRunning(entry.status)),
        ['transcriptions'],
    );

    return (
        <Page
            title="Transkription"
            description="Diktate und Sitzungen in Text umwandeln. Nur Sie sehen Ihre Aufnahmen und Texte."
        >
            {mayUpload ? <Upload {...props} /> : null}
            <section className="flex flex-col gap-3">
                <h2 className="text-lg font-semibold">Ihre Texte</h2>
                <p className="text-sm text-muted-foreground">
                    Die Aufnahme wird gelöscht, sobald der Text vorliegt,
                    spätestens nach 24 Stunden. Den Text löschen wir nach{' '}
                    {retentionDays} Tagen. Protokolle gehören in die Ablage der
                    Schule.
                </p>
                {transcriptions.length === 0 ? (
                    <EmptyState
                        icon={<AudioLines />}
                        title="Noch keine Texte"
                    />
                ) : (
                    <Table scrollLabel="Transkriptionen">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Aufnahme</TableHead>
                                <TableHead>Art</TableHead>
                                <TableHead>Schutzstufe</TableHead>
                                <TableHead>Status</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {transcriptions.map((entry) => {
                                const [icon, variant, label] =
                                    STATUS[entry.status];

                                return (
                                    <TableRow key={entry.id}>
                                        <TableCell className="wrap-anywhere">
                                            <Link
                                                href={`/transkription/${entry.id}`}
                                                className="font-medium underline underline-offset-4"
                                            >
                                                {entry.title}
                                            </Link>
                                            <span className="block text-xs text-muted-foreground">
                                                {formatDateTime(
                                                    entry.created_at,
                                                )}
                                            </span>
                                        </TableCell>
                                        <TableCell>
                                            {KIND[entry.recording_kind]}
                                        </TableCell>
                                        <TableCell>
                                            <LevelBadge
                                                level={entry.protection_level}
                                            />
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge
                                                icon={icon}
                                                variant={variant}
                                            >
                                                {label}
                                            </StatusBadge>
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                        </TableBody>
                    </Table>
                )}
            </section>
        </Page>
    );
}

function Upload({
    mayConfidential,
    places,
    confirmation,
    noticeVersion,
    accept,
    maxBytes,
}: Props) {
    const [attempt, setAttempt] = useState(0);
    const form = useForm<{
        recording_kind: 'dictation' | 'meeting' | null;
        concerns_individuals: '0' | '1' | null;
        protection_level: Level | null;
        consent: boolean;
        notice_version: string;
        endpoint_id: string | null;
        file: File | null;
    }>({
        recording_kind: null,
        concerns_individuals: null,
        protection_level: null,
        consent: false,
        notice_version: noticeVersion,
        endpoint_id: null,
        file: null,
    });
    const { data, setData, errors } = form;
    const kind = data.recording_kind;
    const individuals = data.concerns_individuals === '1';
    const level = individuals ? 'sensitive' : data.protection_level;
    const chooseLevel =
        kind === 'dictation' ||
        (kind === 'meeting' && data.concerns_individuals === '0');
    const place = level ? places[level] : null;
    // Einwilligung und Betriebsort gehören zusammen: Jede Änderung oben verlangt sie neu
    const change = (values: Partial<typeof data>) =>
        setData((current) => {
            const next = { ...current, consent: false, ...values };
            const chosen =
                next.concerns_individuals === '1'
                    ? 'sensitive'
                    : next.protection_level;

            return {
                ...next,
                endpoint_id: chosen ? (places[chosen]?.id ?? null) : null,
            };
        });
    const reason = (value: Level): string | null =>
        !mayConfidential && (value === 'confidential' || value === 'sensitive')
            ? 'Ihre Rolle darf keine vertraulichen Daten verarbeiten.'
            : places[value] === null
              ? 'Dafür ist kein Modell freigegeben.'
              : null;
    const blocked = individuals ? reason('sensitive') : null;

    return (
        <Card>
            <CardHeader
                title="Aufnahme umwandeln"
                description="Nehmen Sie mit dem Handy oder Computer auf und laden Sie die Datei hier hoch."
            />
            <CardContent>
                <form
                    noValidate
                    className="flex flex-col gap-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        setAttempt((count) => count + 1);
                        form.post('/transkription', { preserveScroll: true });
                    }}
                >
                    <ErrorSummary
                        attempt={attempt}
                        errors={Object.entries(errors).map(
                            ([field, message]) => ({ field, message }),
                        )}
                    />
                    <div id="recording_kind">
                        <RadioGroup
                            legend="Was haben Sie aufgenommen?"
                            name="recording_kind"
                            required
                            value={kind}
                            error={errors.recording_kind}
                            onChange={(value) =>
                                change({
                                    recording_kind: value as
                                        | 'dictation'
                                        | 'meeting',
                                    concerns_individuals: null,
                                    protection_level: null,
                                })
                            }
                            options={[
                                {
                                    value: 'dictation',
                                    label: 'Eigenes Diktat',
                                    hint: 'Nur Ihre Stimme ist zu hören.',
                                },
                                {
                                    value: 'meeting',
                                    label: 'Sitzung oder Gespräch',
                                    hint: 'Andere Personen sind zu hören. Es braucht ihre Einwilligung vor der Aufnahme.',
                                },
                            ]}
                        />
                    </div>
                    {kind === 'meeting' ? (
                        <div id="concerns_individuals">
                            <RadioGroup
                                legend="Geht es um einzelne Kinder, Eltern oder Mitarbeitende?"
                                name="concerns_individuals"
                                required
                                value={data.concerns_individuals}
                                error={errors.concerns_individuals}
                                onChange={(value) =>
                                    change({
                                        concerns_individuals: value as
                                            | '0'
                                            | '1',
                                        protection_level: null,
                                    })
                                }
                                options={[
                                    {
                                        value: '1',
                                        label: 'Ja, auch nur zum Teil',
                                        hint: 'Standortgespräch, Elterngespräch, Mitarbeitergespräch: wird nur auf dem eigenen Server der Schule umgewandelt.',
                                    },
                                    {
                                        value: '0',
                                        label: 'Nein',
                                        hint: 'Teamsitzung zu Planung, Organisation oder Unterricht.',
                                    },
                                ]}
                            />
                        </div>
                    ) : null}
                    {chooseLevel ? (
                        <div id="protection_level">
                            <RadioGroup
                                legend="Schutzstufe"
                                name="protection_level"
                                required
                                value={data.protection_level}
                                error={errors.protection_level}
                                onChange={(value) =>
                                    change({ protection_level: value as Level })
                                }
                                options={LEVELS.filter(
                                    (value) => EXAMPLE[kind][value] !== '',
                                ).map((value) => ({
                                    value,
                                    label: LEVEL_LABEL[value],
                                    hint: reason(value) ?? EXAMPLE[kind][value],
                                    disabled: reason(value) !== null,
                                }))}
                            />
                        </div>
                    ) : null}
                    {blocked ? (
                        <Alert
                            variant="warning"
                            title="Hier nicht möglich"
                        >{`Gespräche über einzelne Personen gelten als «${LEVEL_LABEL.sensitive}». ${blocked} Schreiben Sie das Protokoll von Hand.`}</Alert>
                    ) : null}
                    {place ? (
                        <div
                            id="endpoint_id"
                            className="flex flex-wrap items-center gap-2 text-sm"
                        >
                            <span>Umwandlung bei:</span>
                            <ProcessingBadge
                                location={place.place}
                                provider={place.label}
                            />
                        </div>
                    ) : null}
                    {kind === 'meeting' && place ? (
                        <div
                            id="consent"
                            className="flex flex-col gap-3 rounded-lg border border-border p-4"
                        >
                            <Notice text={place.notice} />
                            <Checkbox
                                label={confirmation}
                                checked={data.consent}
                                error={errors.consent ?? errors.notice_version}
                                onChange={(event) =>
                                    setData('consent', event.target.checked)
                                }
                            />
                        </div>
                    ) : null}
                    {place ? (
                        <>
                            <div id="file" className="flex flex-col gap-2">
                                <FileDrop
                                    label="Aufnahme hierher ziehen"
                                    files={data.file ? [data.file] : []}
                                    onFilesChange={(files) =>
                                        setData('file', files.at(-1) ?? null)
                                    }
                                    accept={accept}
                                    typeLabel="MP3, M4A, WAV, OGG, WebM oder FLAC"
                                    maxSize={maxBytes}
                                />
                                <p className="text-sm text-muted-foreground">
                                    25 MB reichen für rund 50 Minuten in
                                    üblicher Sprachqualität (M4A oder MP3).
                                    Löschen Sie die Aufnahme nach dem Hochladen
                                    auch auf dem Gerät.
                                </p>
                                {errors.file ? (
                                    <p
                                        role="alert"
                                        className="text-sm text-destructive"
                                    >
                                        {errors.file}
                                    </p>
                                ) : null}
                            </div>
                            <Button
                                type="submit"
                                loading={form.processing}
                                className="self-start"
                            >
                                Hochladen und umwandeln
                            </Button>
                        </>
                    ) : null}
                </form>
            </CardContent>
        </Card>
    );
}

function Notice({ text }: { text: string }) {
    const [copied, setCopied] = useState(false);

    return (
        <div className="flex flex-col gap-2">
            <h3 className="font-medium">Text für Einladung und Ansage</h3>
            <p className="text-sm text-muted-foreground">
                Schicken Sie ihn mit der Einladung und lesen Sie das Wichtigste
                vor der Aufnahme vor. Ergänzen Sie die Stellen in eckigen
                Klammern.
            </p>
            <p className="max-h-72 overflow-y-auto rounded-md bg-muted p-3 text-sm whitespace-pre-wrap">
                {text}
            </p>
            <Button
                variant="outline"
                size="sm"
                icon={<Copy />}
                className="self-start"
                onClick={() =>
                    void navigator.clipboard
                        .writeText(text)
                        .then(() => setCopied(true))
                }
            >
                <span aria-live="polite">
                    {copied ? 'Kopiert' : 'Text kopieren'}
                </span>
            </Button>
        </div>
    );
}

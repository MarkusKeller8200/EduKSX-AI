import { router } from '@inertiajs/react';
import {
    Button,
    Card,
    CardContent,
    CardHeader,
    EmptyState,
    Metric,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { RefreshCw, Server } from '@eduksx/ui/lucide';
import { useState } from 'react';
import { ReachableBadge } from '@/components/badges';
import Page, { LinkButton } from '@/components/page';
import { formatDateTime, formatNumber, LEVEL_LABEL } from '@/lib/labels';
import type { Level } from '@/types/shared';

type Props = {
    endpoints: {
        id: string;
        name: string;
        ok: boolean | null;
        latency: number | null;
        gpu: number | null;
        message: string | null;
        at: string | null;
    }[];
    index: Record<string, number>;
    queue: { waiting: number; failed: number };
    usage: {
        name: string;
        requests: number;
        tokens: number;
        duration: number | null;
        errors: number;
        blocked: number;
    }[];
    levels: { level: Level; total: number }[];
    feedback: {
        feedback: 'helpful' | 'not_helpful';
        feedback_reason: string | null;
        total: number;
    }[];
};

const REASON: Record<string, string> = {
    wrong: 'Falsch oder erfunden',
    incomplete: 'Unvollständig',
    not_useful: 'Nicht hilfreich',
    tone: 'Unpassend für die Schule',
    other: 'Anderes',
};

export default function Status(props: Props) {
    const [busy, setBusy] = useState(false);
    const requests = props.usage.reduce((sum, row) => sum + row.requests, 0);
    const sum = (value: string) =>
        props.feedback
            .filter((row) => row.feedback === value)
            .reduce((total, row) => total + row.total, 0);
    const helpful = sum('helpful');
    const notHelpful = sum('not_helpful');
    const index = (keys: string[]) =>
        keys.reduce((total, key) => total + (props.index[key] ?? 0), 0);

    return (
        <Page
            title="Systemzustand"
            description="Betriebsorte jetzt, Nutzung der letzten 30 Tage. Nur Zahlen, keine Personen und keine Inhalte."
            actions={
                props.endpoints.length > 0 ? (
                    <Button
                        icon={<RefreshCw />}
                        loading={busy}
                        onClick={() =>
                            router.post(
                                '/admin/systemzustand/pruefen',
                                {},
                                {
                                    onStart: () => setBusy(true),
                                    onFinish: () => setBusy(false),
                                },
                            )
                        }
                    >
                        Jetzt prüfen
                    </Button>
                ) : null
            }
        >
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Metric label="Anfragen" value={formatNumber(requests)} />
                <Metric
                    label="Hilfreiche Antworten"
                    value={
                        helpful + notHelpful > 0
                            ? `${Math.round((helpful / (helpful + notHelpful)) * 100)} %`
                            : 'Keine Angaben'
                    }
                />
                <Metric
                    label="Dateien im Suchindex"
                    value={`${formatNumber(index(['indexed']))} bereit, ${formatNumber(index(['pending', 'indexing']))} offen`}
                />
                <Metric
                    label="Aufträge im Hintergrund"
                    value={`${formatNumber(props.queue.waiting)} warten, ${formatNumber(props.queue.failed)} fehlgeschlagen`}
                />
            </div>
            <section className="flex flex-col gap-3">
                <h2 className="text-lg font-semibold">Aktive Betriebsorte</h2>
                {props.endpoints.length === 0 ? (
                    <EmptyState
                        icon={<Server />}
                        title="Kein Betriebsort ist aktiv"
                        description="Ohne Betriebsort beantwortet EduKSX-AI keine Fragen."
                        action={
                            <LinkButton href="/admin/betriebsorte">
                                Betriebsorte öffnen
                            </LinkButton>
                        }
                    />
                ) : (
                    <Table scrollLabel="Aktive Betriebsorte">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Betriebsort</TableHead>
                                <TableHead>Zustand</TableHead>
                                <TableHead numeric>Antwortzeit</TableHead>
                                <TableHead>Geprüft</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {props.endpoints.map((endpoint) => (
                                <TableRow key={endpoint.id}>
                                    <TableCell>{endpoint.name}</TableCell>
                                    <TableCell>
                                        <ReachableBadge ok={endpoint.ok} />
                                        {endpoint.message ? (
                                            <span className="block text-xs text-muted-foreground">
                                                {endpoint.message}
                                            </span>
                                        ) : null}
                                    </TableCell>
                                    <TableCell numeric>
                                        {endpoint.latency !== null
                                            ? `${endpoint.latency} ms`
                                            : '–'}
                                    </TableCell>
                                    <TableCell>
                                        {endpoint.at
                                            ? formatDateTime(endpoint.at)
                                            : '–'}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </section>
            {props.usage.length > 0 ? (
                <section className="flex flex-col gap-3">
                    <h2 className="text-lg font-semibold">Nutzung je Modell</h2>
                    <Table scrollLabel="Nutzung je Modell">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Modell</TableHead>
                                <TableHead numeric>Anfragen</TableHead>
                                <TableHead numeric>Tokens</TableHead>
                                <TableHead numeric>Dauer (Mittel)</TableHead>
                                <TableHead numeric>Fehler</TableHead>
                                <TableHead numeric>Abgewiesen</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {props.usage.map((row) => (
                                <TableRow key={row.name}>
                                    <TableCell>{row.name}</TableCell>
                                    <TableCell numeric>
                                        {formatNumber(row.requests)}
                                    </TableCell>
                                    <TableCell numeric>
                                        {formatNumber(row.tokens)}
                                    </TableCell>
                                    <TableCell numeric>
                                        {row.duration !== null
                                            ? `${(row.duration / 1000).toFixed(1)} s`
                                            : '–'}
                                    </TableCell>
                                    <TableCell numeric>
                                        {formatNumber(row.errors)}
                                    </TableCell>
                                    <TableCell numeric>
                                        {formatNumber(row.blocked)}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </section>
            ) : null}
            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader title="Anfragen je Schutzstufe" />
                    <CardContent>
                        <dl className="grid grid-cols-[1fr_auto] gap-2 text-sm">
                            {props.levels.map((row) => (
                                <div key={row.level} className="contents">
                                    <dt>{LEVEL_LABEL[row.level]}</dt>
                                    <dd className="tabular-nums">
                                        {formatNumber(row.total)}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader title="Rückmeldungen" />
                    <CardContent>
                        {helpful + notHelpful === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Noch keine Rückmeldungen.
                            </p>
                        ) : (
                            <dl className="grid grid-cols-[1fr_auto] gap-2 text-sm">
                                <dt>Hilfreich</dt>
                                <dd className="tabular-nums">
                                    {formatNumber(helpful)}
                                </dd>
                                {props.feedback
                                    .filter(
                                        (row) => row.feedback === 'not_helpful',
                                    )
                                    .map((row) => (
                                        <div
                                            key={row.feedback_reason ?? 'ohne'}
                                            className="contents"
                                        >
                                            <dt>
                                                Nicht hilfreich:{' '}
                                                {REASON[
                                                    row.feedback_reason ?? ''
                                                ] ?? 'ohne Grund'}
                                            </dt>
                                            <dd className="tabular-nums">
                                                {formatNumber(row.total)}
                                            </dd>
                                        </div>
                                    ))}
                            </dl>
                        )}
                    </CardContent>
                </Card>
            </div>
        </Page>
    );
}

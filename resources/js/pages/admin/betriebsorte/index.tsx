import { Link } from '@inertiajs/react';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Plus } from '@eduksx/ui/lucide';
import { LevelBadge, OnOffBadge, ReachableBadge } from '@/components/badges';
import Page, { LinkButton } from '@/components/page';
import {
    APPROVAL_LABEL,
    DPA_LABEL,
    formatDateTime,
    KIND_LABEL,
} from '@/lib/labels';
import type { Level } from '@/types/shared';

type Endpoint = {
    id: string;
    name: string;
    kind: string;
    location: string | null;
    level: Level;
    approval: string;
    dpa: string;
    active: boolean;
    cloud_act: boolean;
    models: number;
    check: {
        at: string;
        ok: boolean;
        latency: number | null;
        message: string | null;
    } | null;
};

export default function Endpoints({ endpoints }: { endpoints: Endpoint[] }) {
    return (
        <Page
            title="Betriebsorte"
            description="Wo Modelle rechnen und bis zu welcher Schutzstufe. Freigeben darf nur die Schule nach der Datenschutzprüfung."
            actions={
                <LinkButton
                    href="/admin/betriebsorte/neu"
                    icon={<Plus aria-hidden className="size-4" />}
                >
                    Neuer Betriebsort
                </LinkButton>
            }
        >
            <Table scrollLabel="Betriebsorte">
                <TableHeader>
                    <TableRow>
                        <TableHead>Betriebsort</TableHead>
                        <TableHead>Zustand</TableHead>
                        <TableHead>Zulässig bis</TableHead>
                        <TableHead>Freigabe und Vertrag</TableHead>
                        <TableHead numeric>Modelle</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {endpoints.map((endpoint) => (
                        <TableRow key={endpoint.id}>
                            <TableCell>
                                <Link
                                    href={`/admin/betriebsorte/${endpoint.id}`}
                                    className="font-medium underline underline-offset-4"
                                >
                                    {endpoint.name}
                                </Link>
                                <span className="block text-xs text-muted-foreground">
                                    {KIND_LABEL[endpoint.kind]}
                                    {endpoint.location
                                        ? `, ${endpoint.location}`
                                        : ''}
                                </span>
                            </TableCell>
                            <TableCell>
                                <span className="flex flex-col items-start gap-1">
                                    <OnOffBadge on={endpoint.active} />
                                    {endpoint.active ? (
                                        <ReachableBadge
                                            ok={endpoint.check?.ok}
                                        />
                                    ) : null}
                                    {endpoint.active && endpoint.check ? (
                                        <span className="text-xs text-muted-foreground">
                                            {formatDateTime(endpoint.check.at)}
                                        </span>
                                    ) : null}
                                </span>
                            </TableCell>
                            <TableCell>
                                <LevelBadge level={endpoint.level} />
                            </TableCell>
                            <TableCell>
                                {APPROVAL_LABEL[endpoint.approval]}
                                <span className="block text-xs text-muted-foreground">
                                    Vertrag: {DPA_LABEL[endpoint.dpa]}
                                    {endpoint.cloud_act
                                        ? ', untersteht dem US CLOUD Act'
                                        : ''}
                                </span>
                            </TableCell>
                            <TableCell numeric>{endpoint.models}</TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </Page>
    );
}

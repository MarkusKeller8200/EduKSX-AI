import { Link, usePage } from '@inertiajs/react';
import {
    EmptyState,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { BookOpen, Plus } from '@eduksx/ui/lucide';
import { LevelBadge, ScopeBadge } from '@/components/badges';
import Page, { LinkButton } from '@/components/page';
import type { Level, Scope, SharedProps } from '@/types/shared';

type Collection = {
    id: string;
    name: string;
    description: string | null;
    protection_level: Level;
    sharing_scope: Scope;
    owner: string;
    mine: boolean;
    files: number;
};

export default function Knowledge({
    collections,
}: {
    collections: Collection[];
}) {
    const may = usePage<SharedProps>().props.auth?.can['knowledge.write'];
    const create = may ? (
        <LinkButton
            href="/wissen/neu"
            icon={<Plus aria-hidden className="size-4" />}
        >
            Neue Sammlung
        </LinkButton>
    ) : null;

    return (
        <Page
            title="Wissen"
            description="Sammlungen von Dokumenten, auf die sich Antworten stützen und die sie als Quelle nennen"
            actions={collections.length > 0 ? create : null}
        >
            {collections.length === 0 ? (
                <EmptyState
                    icon={<BookOpen />}
                    title="Noch keine Sammlungen"
                    description="Laden Sie zum Beispiel Reglemente oder Vorlagen hoch."
                    action={create}
                />
            ) : (
                <Table scrollLabel="Sammlungen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Sammlung</TableHead>
                            <TableHead>Schutzstufe</TableHead>
                            <TableHead>Freigabe</TableHead>
                            <TableHead numeric>Dateien</TableHead>
                            <TableHead>Verantwortlich</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {collections.map((collection) => (
                            <TableRow key={collection.id}>
                                <TableCell>
                                    <Link
                                        href={`/wissen/${collection.id}`}
                                        className="font-medium underline underline-offset-4"
                                    >
                                        {collection.name}
                                    </Link>
                                    <span className="block text-xs text-muted-foreground">
                                        {collection.description}
                                    </span>
                                </TableCell>
                                <TableCell>
                                    <LevelBadge
                                        level={collection.protection_level}
                                    />
                                </TableCell>
                                <TableCell>
                                    <ScopeBadge
                                        scope={collection.sharing_scope}
                                    />
                                </TableCell>
                                <TableCell numeric>
                                    {collection.files}
                                </TableCell>
                                <TableCell>
                                    {collection.mine ? 'Sie' : collection.owner}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
        </Page>
    );
}

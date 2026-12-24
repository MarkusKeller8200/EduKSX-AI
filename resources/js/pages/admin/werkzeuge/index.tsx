import { Link, router } from '@inertiajs/react';
import {
    Alert,
    Button,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Plug, Plus } from '@eduksx/ui/lucide';
import { useState } from 'react';
import { LevelBadge, OnOffBadge } from '@/components/badges';
import Page, { LinkButton } from '@/components/page';
import { TOOL_KIND_LABEL } from '@/lib/labels';
import type { Level } from '@/types/shared';

type Tool = {
    id: string;
    name: string;
    tool_kind: string;
    description: string | null;
    server_url: string | null;
    max_protection_level: Level;
    is_enabled: boolean;
};

export default function Tools({ tools }: { tools: Tool[] }) {
    const [testing, setTesting] = useState<string | null>(null);

    return (
        <Page
            title="Werkzeuge"
            description="Was Modelle zusätzlich nachschlagen dürfen"
            actions={
                <LinkButton
                    href="/admin/werkzeuge/neu"
                    icon={<Plus aria-hidden className="size-4" />}
                >
                    Neues Werkzeug
                </LinkButton>
            }
        >
            <Alert variant="info">
                Verwendet werden nur Werkzeuge, die laut Server nichts
                verändern. In Unterhaltungen mit Anhängen, Wissen oder Websuche
                sind sie aus, damit fremde Texte kein Werkzeug auslösen.
            </Alert>
            <Table scrollLabel="Werkzeuge">
                <TableHeader>
                    <TableRow>
                        <TableHead>Werkzeug</TableHead>
                        <TableHead>Art</TableHead>
                        <TableHead>Zulässig bis</TableHead>
                        <TableHead>Zustand</TableHead>
                        <TableHead>
                            <span className="sr-only">Aktionen</span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {tools.map((tool) => (
                        <TableRow key={tool.id}>
                            <TableCell>
                                <Link
                                    href={`/admin/werkzeuge/${tool.id}`}
                                    className="font-medium underline underline-offset-4"
                                >
                                    {tool.name}
                                </Link>
                                <span className="block text-xs text-muted-foreground">
                                    {tool.description}
                                </span>
                            </TableCell>
                            <TableCell>
                                {TOOL_KIND_LABEL[tool.tool_kind]}
                            </TableCell>
                            <TableCell>
                                <LevelBadge level={tool.max_protection_level} />
                            </TableCell>
                            <TableCell>
                                <OnOffBadge on={tool.is_enabled} />
                            </TableCell>
                            <TableCell className="text-right">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    icon={<Plug />}
                                    disabled={!tool.server_url}
                                    loading={testing === tool.id}
                                    aria-label={`Werkzeug «${tool.name}» testen`}
                                    onClick={() =>
                                        router.post(
                                            `/admin/werkzeuge/${tool.id}/pruefen`,
                                            {},
                                            {
                                                preserveState: true,
                                                onStart: () =>
                                                    setTesting(tool.id),
                                                onFinish: () =>
                                                    setTesting(null),
                                            },
                                        )
                                    }
                                >
                                    Testen
                                </Button>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </Page>
    );
}

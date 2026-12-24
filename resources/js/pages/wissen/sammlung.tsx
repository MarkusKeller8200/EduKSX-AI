import { router, usePage, usePoll } from '@inertiajs/react';
import {
    Alert,
    Button,
    Card,
    CardContent,
    CardHeader,
    DeleteButton,
    EmptyState,
    FileDrop,
    formatBytes,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import {
    CircleAlert,
    CircleCheck,
    CircleX,
    Clock,
    FileText,
    RefreshCw,
} from '@eduksx/ui/lucide';
import { useEffect, useState } from 'react';
import { LevelBadge, ScopeBadge, StatusBadge } from '@/components/badges';
import Page, { LinkButton } from '@/components/page';
import { formatDateTime } from '@/lib/labels';
import type { Level, Scope, SharedProps } from '@/types/shared';

type Status = 'pending' | 'indexing' | 'indexed' | 'no_text' | 'failed';
type FileEntry = {
    id: string;
    file_name: string;
    size_bytes: number;
    index_status: Status;
    chunk_count: number;
    indexed_at: string | null;
};

const STATUS = {
    pending: [Clock, 'outline', 'Wartet'],
    indexing: [Clock, 'info', 'Wird indexiert'],
    indexed: [CircleCheck, 'success', 'Bereit'],
    no_text: [CircleAlert, 'warning', 'Ohne Text'],
    failed: [CircleX, 'destructive', 'Fehlgeschlagen'],
} as const;

export default function Collection({
    collection,
    files,
    semanticSearch,
    maxBytes,
}: {
    collection: {
        id: string;
        name: string;
        description: string | null;
        protection_level: Level;
        sharing_scope: Scope;
        owner: string;
        editable: boolean;
    };
    files: FileEntry[];
    semanticSearch: boolean;
    maxBytes: number;
}) {
    const { errors } = usePage<SharedProps>().props;
    const [selected, setSelected] = useState<File[]>([]);
    const [busy, setBusy] = useState(false);
    const running = files.some((file) =>
        ['pending', 'indexing'].includes(file.index_status),
    );
    const poll = usePoll(3000, { only: ['files'] }, { autoStart: false });
    const uploadError =
        errors.files ??
        Object.entries(errors).find(([key]) => key.startsWith('files.'))?.[1];

    // Status nachladen, solange der Suchindex aufgebaut wird
    useEffect(() => {
        if (running) {
            poll.start();
        }

        return () => poll.stop();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [running]);

    return (
        <Page
            title={collection.name}
            description={collection.description}
            actions={
                collection.editable ? (
                    <>
                        <DeleteButton
                            size="default"
                            itemKind="Sammlung"
                            itemName={collection.name}
                            consequence="Alle Dateien und der Suchindex werden endgültig gelöscht."
                            onDelete={() =>
                                router.delete(`/wissen/${collection.id}`)
                            }
                        />
                        <LinkButton
                            href={`/wissen/${collection.id}/bearbeiten`}
                            variant="outline"
                        >
                            Bearbeiten
                        </LinkButton>
                    </>
                ) : null
            }
        >
            <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                <LevelBadge level={collection.protection_level} />
                <ScopeBadge scope={collection.sharing_scope} />
                <span>Verantwortlich: {collection.owner}</span>
            </div>
            {!semanticSearch ? (
                <Alert variant="info" title="Suche nur nach Wörtern">
                    Für diese Schutzstufe ist kein Modell für den Suchindex
                    freigegeben. Gefunden werden darum nur gleiche Wörter, keine
                    ähnlichen Bedeutungen.
                </Alert>
            ) : null}
            {collection.editable ? (
                <Card>
                    <CardHeader
                        title="Dateien hinzufügen"
                        description="PDF, Word, Excel, Text, Markdown und CSV"
                    />
                    <CardContent className="flex flex-col gap-3">
                        <FileDrop
                            files={selected}
                            onFilesChange={setSelected}
                            accept=".pdf,.docx,.xlsx,.txt,.md,.csv"
                            typeLabel="PDF, Word, Excel, Text"
                            maxSize={maxBytes}
                            multiple
                        />
                        {uploadError ? (
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                {uploadError}
                            </p>
                        ) : null}
                        {selected.length > 0 ? (
                            <Button
                                loading={busy}
                                className="self-start"
                                onClick={() =>
                                    router.post(
                                        `/wissen/${collection.id}/dateien`,
                                        { files: selected },
                                        {
                                            preserveScroll: true,
                                            onStart: () => setBusy(true),
                                            onSuccess: () => setSelected([]),
                                            onFinish: () => setBusy(false),
                                        },
                                    )
                                }
                            >
                                Hochladen
                            </Button>
                        ) : null}
                    </CardContent>
                </Card>
            ) : null}
            {files.length === 0 ? (
                <EmptyState icon={<FileText />} title="Noch keine Dateien" />
            ) : (
                <section className="flex flex-col gap-3">
                    <div className="flex items-center justify-between gap-2">
                        <h2 className="text-lg font-semibold">
                            Dateien ({files.length})
                        </h2>
                        {collection.editable ? (
                            <Button
                                size="sm"
                                variant="outline"
                                icon={<RefreshCw />}
                                disabled={running}
                                onClick={() =>
                                    router.post(
                                        `/wissen/${collection.id}/indexieren`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                Neu indexieren
                            </Button>
                        ) : null}
                    </div>
                    <Table scrollLabel="Dateien">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Datei</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead numeric>Abschnitte</TableHead>
                                <TableHead numeric>Grösse</TableHead>
                                <TableHead>
                                    <span className="sr-only">Aktionen</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {files.map((file) => {
                                const [icon, variant, label] =
                                    STATUS[file.index_status];

                                return (
                                    <TableRow key={file.id}>
                                        <TableCell className="wrap-anywhere">
                                            <a
                                                href={`/wissen/${collection.id}/dateien/${file.id}`}
                                                download
                                                className="underline underline-offset-4"
                                            >
                                                {file.file_name}
                                            </a>
                                            {file.indexed_at ? (
                                                <span className="block text-xs text-muted-foreground">
                                                    indexiert am{' '}
                                                    {formatDateTime(
                                                        file.indexed_at,
                                                    )}
                                                </span>
                                            ) : null}
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge
                                                icon={icon}
                                                variant={variant}
                                            >
                                                {label}
                                            </StatusBadge>
                                        </TableCell>
                                        <TableCell numeric>
                                            {file.chunk_count}
                                        </TableCell>
                                        <TableCell numeric>
                                            {formatBytes(file.size_bytes)}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {collection.editable ? (
                                                <DeleteButton
                                                    iconOnly
                                                    itemKind="Datei"
                                                    itemName={file.file_name}
                                                    onDelete={() =>
                                                        router.delete(
                                                            `/wissen/${collection.id}/dateien/${file.id}`,
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                />
                                            ) : null}
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                        </TableBody>
                    </Table>
                </section>
            )}
        </Page>
    );
}

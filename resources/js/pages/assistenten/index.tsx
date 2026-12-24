import { router, usePage } from '@inertiajs/react';
import {
    Button,
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    EmptyState,
    IconButton,
    MoreMenu,
    SearchField,
} from '@eduksx/ui';
import {
    Bot,
    Download,
    Lock,
    MessageSquareText,
    Pencil,
    Plus,
    Star,
    Upload,
} from '@eduksx/ui/lucide';
import { useRef, useState } from 'react';
import { LevelBadge, ScopeBadge } from '@/components/badges';
import Page, { LinkButton } from '@/components/page';
import { send } from '@/lib/api';
import type { Level, Scope, SharedProps } from '@/types/shared';

type Assistant = {
    id: string;
    name: string;
    symbol: string | null;
    description: string | null;
    protection_level: Level;
    sharing_scope: Scope;
    owner: string;
    mine: boolean;
    favorite: boolean;
    editable: boolean;
    locked: string | null;
};

export default function Assistants({
    assistants,
}: {
    assistants: Assistant[];
}) {
    const { auth, errors } = usePage<SharedProps>().props;
    const may = auth?.can['assistants.write'] ?? false;
    const [query, setQuery] = useState('');
    const [favorites, setFavorites] = useState(
        () => new Set(assistants.filter((a) => a.favorite).map((a) => a.id)),
    );
    const input = useRef<HTMLInputElement>(null);
    const search = query.trim().toLocaleLowerCase('de-CH');
    const shown = assistants
        .filter((a) =>
            `${a.name} ${a.description ?? ''}`
                .toLocaleLowerCase('de-CH')
                .includes(search),
        )
        .sort(
            (a, b) =>
                Number(favorites.has(b.id)) - Number(favorites.has(a.id)) ||
                a.name.localeCompare(b.name, 'de-CH'),
        );

    const toggle = async (id: string): Promise<void> => {
        const next = new Set(favorites);
        const add = !next.delete(id);
        if (add) {
            next.add(id);
        }
        setFavorites(next);
        await send(add ? 'PUT' : 'DELETE', `/api/v1/me/favorites/${id}`).catch(
            () => setFavorites(favorites),
        );
    };

    return (
        <Page
            title="Assistenten"
            description="Vorbereitete Helfer mit eigenen Anweisungen und eigenem Wissen"
            actions={
                may ? (
                    <>
                        <Button
                            variant="outline"
                            icon={<Upload />}
                            onClick={() => input.current?.click()}
                        >
                            Importieren
                        </Button>
                        <input
                            ref={input}
                            type="file"
                            accept="application/json,.json"
                            hidden
                            onChange={(event) => {
                                const file = event.target.files?.[0];
                                if (file) {
                                    router.post('/assistenten/import', {
                                        file,
                                    });
                                }
                                event.target.value = '';
                            }}
                        />
                        <LinkButton
                            href="/assistenten/neu"
                            icon={<Plus aria-hidden className="size-4" />}
                        >
                            Neuer Assistent
                        </LinkButton>
                    </>
                ) : null
            }
        >
            {errors.file ? (
                <p role="alert" className="text-sm text-destructive">
                    {errors.file}
                </p>
            ) : null}
            {assistants.length > 6 ? (
                <SearchField
                    value={query}
                    onValueChange={setQuery}
                    aria-label="Assistenten durchsuchen"
                    placeholder="Assistent suchen"
                />
            ) : null}
            {shown.length === 0 ? (
                <EmptyState
                    icon={<Bot />}
                    title={
                        assistants.length === 0
                            ? 'Noch keine Assistenten'
                            : 'Nichts gefunden'
                    }
                    description={
                        assistants.length === 0
                            ? 'Ein Assistent spart Ihnen, dieselben Anweisungen immer neu zu schreiben.'
                            : 'Versuchen Sie einen anderen Suchbegriff.'
                    }
                />
            ) : (
                <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {shown.map((assistant) => (
                        <li key={assistant.id} className="flex">
                            <Card className="flex w-full flex-col">
                                <CardHeader
                                    title={
                                        <>
                                            {assistant.symbol ? (
                                                <span
                                                    aria-hidden
                                                    className="mr-2"
                                                >
                                                    {assistant.symbol}
                                                </span>
                                            ) : null}
                                            {assistant.name}
                                        </>
                                    }
                                    description={assistant.description}
                                    action={
                                        <IconButton
                                            size="icon-sm"
                                            variant="ghost"
                                            label={`Favorit: ${assistant.name}`}
                                            pressed={favorites.has(
                                                assistant.id,
                                            )}
                                            icon={
                                                <Star
                                                    className={
                                                        favorites.has(
                                                            assistant.id,
                                                        )
                                                            ? 'fill-current'
                                                            : undefined
                                                    }
                                                />
                                            }
                                            onClick={() =>
                                                void toggle(assistant.id)
                                            }
                                        />
                                    }
                                />
                                <CardContent className="flex flex-1 flex-col justify-end gap-2">
                                    <div className="flex flex-wrap gap-2">
                                        <LevelBadge
                                            level={assistant.protection_level}
                                        />
                                        <ScopeBadge
                                            scope={assistant.sharing_scope}
                                        />
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        Verantwortlich:{' '}
                                        {assistant.mine
                                            ? 'Sie'
                                            : assistant.owner}
                                    </p>
                                    {assistant.locked ? (
                                        <p className="flex items-start gap-2 text-sm">
                                            <Lock
                                                aria-hidden
                                                className="mt-0.5 size-4 shrink-0"
                                            />
                                            {assistant.locked}
                                        </p>
                                    ) : null}
                                </CardContent>
                                <CardFooter className="flex items-center justify-between gap-2">
                                    {assistant.locked ? (
                                        <span className="text-sm text-muted-foreground">
                                            Für Sie gesperrt
                                        </span>
                                    ) : (
                                        <LinkButton
                                            href={`/?assistent=${assistant.id}`}
                                            size="sm"
                                            variant="secondary"
                                            icon={
                                                <MessageSquareText
                                                    aria-hidden
                                                    className="size-4"
                                                />
                                            }
                                        >
                                            Chat beginnen
                                        </LinkButton>
                                    )}
                                    <MoreMenu
                                        label={`Aktionen für «${assistant.name}»`}
                                        items={[
                                            ...(assistant.editable
                                                ? [
                                                      {
                                                          id: 'bearbeiten',
                                                          label: 'Bearbeiten',
                                                          icon: <Pencil />,
                                                          onSelect: () =>
                                                              router.visit(
                                                                  `/assistenten/${assistant.id}/bearbeiten`,
                                                              ),
                                                      },
                                                  ]
                                                : []),
                                            {
                                                id: 'exportieren',
                                                label: 'Exportieren',
                                                icon: <Download />,
                                                onSelect: () =>
                                                    window.location.assign(
                                                        `/assistenten/${assistant.id}/export`,
                                                    ),
                                            },
                                        ]}
                                    />
                                </CardFooter>
                            </Card>
                        </li>
                    ))}
                </ul>
            )}
        </Page>
    );
}

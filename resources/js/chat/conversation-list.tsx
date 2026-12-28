import { Link, router } from '@inertiajs/react';
import {
    AlertDialog,
    Button,
    cn,
    Dialog,
    MoreMenu,
    SearchField,
    Spinner,
} from '@eduksx/ui';
import { Pencil, Pin, PinOff, Plus, Trash2 } from '@eduksx/ui/lucide';
import { useEffect, useState } from 'react';
import type { ConversationSummary } from '@/chat/types';
import type { Chat } from '@/chat/use-chat';
import { TextField } from '@/components/form';
import { LinkButton } from '@/components/page';
import { getJson } from '@/lib/api';
import { FOCUS_RING } from '@/lib/focus';
import { formatDate, LEVEL_LABEL } from '@/lib/labels';

/** Unterhaltungen nach Zeit gruppiert, mit Suche in Titel und Inhalt. */
export default function ConversationList({ chat }: { chat: Chat }) {
    const [query, setQuery] = useState('');
    const [found, setFound] = useState<ConversationSummary[] | null>(null);
    const [renaming, setRenaming] = useState<ConversationSummary | null>(null);
    const [title, setTitle] = useState('');
    const [deleting, setDeleting] = useState<ConversationSummary | null>(null);
    const search = query.trim();

    useEffect(() => {
        if (search.length < 2) {
            return;
        }
        let current = true;
        const timer = setTimeout(() => {
            getJson<{ data: ConversationSummary[] }>(
                `/api/v1/me/conversations?limit=100&q=${encodeURIComponent(search)}`,
            )
                .then(({ data }) => {
                    if (current) {
                        setFound(data);
                    }
                })
                .catch(() => {
                    if (current) {
                        setFound([]);
                    }
                });
        }, 300);

        return () => {
            current = false;
            clearTimeout(timer);
        };
    }, [search, chat.conversations]);

    const searching = search.length >= 2;
    const shown = searching ? (found ?? []) : chat.conversations;

    return (
        <div className="flex flex-col gap-4">
            <LinkButton href="/" icon={<Plus aria-hidden className="size-4" />}>
                Neue Unterhaltung
            </LinkButton>
            <SearchField
                value={query}
                onValueChange={(value) => {
                    setQuery(value);
                    setFound(null);
                }}
                aria-label="Unterhaltungen durchsuchen"
                placeholder="Suchen"
            />
            {searching && found === null ? (
                <Spinner label="Suche läuft" showLabel size="sm" />
            ) : null}
            {shown.length === 0 && (!searching || found !== null) ? (
                <p className="text-sm text-muted-foreground" role="status">
                    {searching
                        ? 'Nichts gefunden.'
                        : 'Noch keine Unterhaltungen.'}
                </p>
            ) : null}
            {group(shown).map(([label, entries]) => (
                <section key={label} aria-label={label}>
                    <h2 className="px-2 pb-1 text-xs font-semibold text-muted-foreground">
                        {label}
                    </h2>
                    <ul className="flex flex-col">
                        {entries.map((entry) => {
                            const active = entry.id === chat.conversation?.id;

                            return (
                                <li
                                    key={entry.id}
                                    className={cn(
                                        'flex items-center gap-1 rounded-md hover:bg-accent',
                                        active && 'bg-accent',
                                    )}
                                >
                                    <Link
                                        href={`/chat/${entry.id}`}
                                        aria-current={
                                            active ? 'page' : undefined
                                        }
                                        className={cn(
                                            'min-w-0 flex-1 px-2 py-1.5 text-sm',
                                            FOCUS_RING,
                                        )}
                                    >
                                        <span className="block truncate">
                                            {entry.title}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">
                                            {
                                                LEVEL_LABEL[
                                                    entry.protection_level
                                                ]
                                            }
                                        </span>
                                        {expiresSoon(entry) ? (
                                            <span className="block text-xs font-medium">
                                                Wird am{' '}
                                                {formatDate(entry.pinned_until)}{' '}
                                                gelöscht. Eine neue Frage
                                                verlängert die Frist.
                                            </span>
                                        ) : null}
                                    </Link>
                                    <MoreMenu
                                        label={`Aktionen für «${entry.title}»`}
                                        items={[
                                            ...(entry.is_pinnable
                                                ? [
                                                      {
                                                          id: 'anheften',
                                                          label: entry.is_pinned
                                                              ? 'Loslösen'
                                                              : 'Anheften',
                                                          icon: entry.is_pinned ? (
                                                              <PinOff />
                                                          ) : (
                                                              <Pin />
                                                          ),
                                                          onSelect: () =>
                                                              void chat.edit(
                                                                  entry,
                                                                  {
                                                                      is_pinned:
                                                                          !entry.is_pinned,
                                                                  },
                                                              ),
                                                      },
                                                  ]
                                                : []),
                                            {
                                                id: 'umbenennen',
                                                label: 'Umbenennen',
                                                icon: <Pencil />,
                                                onSelect: () => {
                                                    setTitle(entry.title);
                                                    setRenaming(entry);
                                                },
                                            },
                                            {
                                                id: 'loeschen',
                                                label: 'Löschen',
                                                icon: <Trash2 />,
                                                destructive: true,
                                                separatorBefore: true,
                                                onSelect: () =>
                                                    setDeleting(entry),
                                            },
                                        ]}
                                    />
                                </li>
                            );
                        })}
                    </ul>
                </section>
            ))}
            <Dialog
                open={renaming !== null}
                onOpenChange={(open) => !open && setRenaming(null)}
                title="Unterhaltung umbenennen"
                size="sm"
                footer={
                    <Button type="submit" form="umbenennen">
                        Speichern
                    </Button>
                }
            >
                <form
                    id="umbenennen"
                    onSubmit={(event) => {
                        event.preventDefault();
                        if (renaming && title.trim() !== '') {
                            void chat.edit(renaming, { title: title.trim() });
                            setRenaming(null);
                        }
                    }}
                >
                    <TextField
                        id="title"
                        label="Titel"
                        value={title}
                        onChange={setTitle}
                        maxLength={150}
                        required
                    />
                </form>
            </Dialog>
            <AlertDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={`Unterhaltung «${deleting?.title ?? ''}» löschen?`}
                description="Nachrichten und Anhänge werden endgültig gelöscht."
                confirmLabel="Löschen"
                tone="destructive"
                onConfirm={async () => {
                    if (!deleting) {
                        return;
                    }
                    const current = deleting.id === chat.conversation?.id;
                    if ((await chat.remove(deleting)) && current) {
                        router.visit('/');
                    }
                    setDeleting(null);
                }}
            />
        </div>
    );
}

const DAY = 24 * 60 * 60 * 1000;

/** Angeheftete Unterhaltung, die in den nächsten 30 Tagen gelöscht wird. */
const expiresSoon = (
    entry: ConversationSummary,
): entry is ConversationSummary & { pinned_until: string } =>
    entry.pinned_until !== null &&
    new Date(entry.pinned_until).getTime() - Date.now() < 30 * DAY;

function group(
    entries: ConversationSummary[],
): [string, ConversationSummary[]][] {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const day = DAY;
    const groups = new Map<string, ConversationSummary[]>([
        ['Angeheftet', []],
        ['Heute', []],
        ['Gestern', []],
        ['Letzte 7 Tage', []],
        ['Älter', []],
    ]);
    for (const entry of entries) {
        const age =
            today.getTime() - new Date(entry.last_activity_at).getTime();
        const label = entry.is_pinned
            ? 'Angeheftet'
            : age <= 0
              ? 'Heute'
              : age <= day
                ? 'Gestern'
                : age <= 7 * day
                  ? 'Letzte 7 Tage'
                  : 'Älter';
        groups.get(label)?.push(entry);
    }

    return [...groups].filter(([, list]) => list.length > 0);
}

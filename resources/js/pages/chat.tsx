import { Head, Link, usePage } from '@inertiajs/react';
import {
    Alert,
    Attachment,
    Button,
    ChatComposer,
    ChatMessage,
    ChatResponseActions,
    ChatThread,
    Dialog,
    ProcessingBadge,
    RATING_REASONS,
    Sheet,
    SourceList,
    Spinner,
} from '@eduksx/ui';
import { MessagesSquare, ShieldAlert } from '@eduksx/ui/lucide';
import { useEffect, useRef, useState } from 'react';
import ChatSettings from '@/chat/chat-settings';
import ConversationList from '@/chat/conversation-list';
import { activeModel, modelFor, usesImages } from '@/chat/model-choice';
import type { ChatEntry, ChatProps, Conversation } from '@/chat/types';
import { useChat } from '@/chat/use-chat';
import type { Chat } from '@/chat/use-chat';
import Answer from '@/components/answer';
import { LevelBadge } from '@/components/badges';
import { formatDateTime, LEVEL_LABEL } from '@/lib/labels';
import type { SharedProps } from '@/types/shared';

const SUGGESTIONS = [
    'Entwirf einen kurzen Elternbrief zum Schulausflug.',
    'Fasse diese Notizen als Protokoll mit Beschlüssen und Pendenzen zusammen: ',
    'Erstelle einen Plan für drei Wochen zum Thema Wasserkreislauf als Tabelle.',
];

export default function ChatPage(props: ChatProps) {
    const { auth } = usePage<SharedProps>().props;
    const chat = useChat(props, auth?.can['models.choose'] ?? false);
    const [list, setList] = useState(false);
    const end = useRef<HTMLDivElement>(null);
    const seen = useRef(0);
    const { level } = chat.settings;
    const images = usesImages(chat, props);
    const chosen = modelFor(props, level, chat.settings, images);
    const model = activeModel(props, level, chat.settings, images);
    // Ein Assistent, dessen Modell für die eigene Gruppe gesperrt ist, lässt sich nicht beginnen
    const locked =
        !chat.conversation && props.assistant?.model_id
            ? props.models.find(
                  (entry) =>
                      entry.id === props.assistant?.model_id &&
                      !entry.is_permitted,
              )
            : undefined;
    const title = chat.conversation?.title ?? 'Neue Unterhaltung';
    const count = chat.messages.length;
    const length = chat.messages.at(-1)?.content.length ?? 0;
    const hasImage = chat.files.some((file) =>
        props.limits.images.includes(file.mime_type),
    );

    // zur neuen Nachricht springen, danach mitlaufen, solange die Person unten ist; wer nach oben scrollt, liest ungestört
    useEffect(() => {
        const page = document.documentElement;
        const added = count > seen.current;
        seen.current = count;
        if (
            added ||
            page.scrollHeight - window.scrollY - window.innerHeight < 200
        ) {
            end.current?.scrollIntoView({ block: 'end' });
        }
    }, [count, length]);

    if (!auth) {
        return null;
    }

    return (
        <>
            <Head title={title} />
            <div className="grid flex-1 gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
                <aside
                    aria-label="Unterhaltungen"
                    className="hidden lg:block lg:border-r lg:border-border lg:pr-4"
                >
                    <ConversationList chat={chat} />
                </aside>
                <div className="flex min-w-0 flex-col gap-4">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h1 className="min-w-0 text-xl font-semibold tracking-tight wrap-anywhere">
                            {props.assistant && count === 0
                                ? `${props.assistant.symbol ?? ''} ${props.assistant.name}`.trim()
                                : title}
                        </h1>
                        <div className="flex flex-wrap items-center gap-2">
                            {chat.conversation?.assistant ? (
                                <span className="text-sm text-muted-foreground">
                                    Assistent:{' '}
                                    {chat.conversation.assistant.name}
                                </span>
                            ) : null}
                            <LevelBadge level={level} />
                            <Button
                                variant="outline"
                                size="sm"
                                className="lg:hidden"
                                icon={<MessagesSquare />}
                                onClick={() => setList(true)}
                            >
                                Unterhaltungen
                            </Button>
                        </div>
                    </div>
                    {chat.conversation?.transcription ? (
                        <Origin source={chat.conversation.transcription} />
                    ) : null}
                    {count === 0 ? (
                        <Intro props={props} />
                    ) : (
                        <ChatThread label="Unterhaltung" busy={chat.busy}>
                            {chat.messages.map((entry, index) => (
                                <Entry
                                    key={entry.id}
                                    entry={entry}
                                    chat={chat}
                                    last={index === count - 1}
                                />
                            ))}
                        </ChatThread>
                    )}
                    <div className="z-10 mt-auto flex flex-col gap-3 rounded-xl border border-border bg-card p-3 shadow-sm sm:sticky sm:bottom-16">
                        {chat.error ? (
                            <Alert
                                variant="destructive"
                                announce
                                onDismiss={() => chat.setError(null)}
                            >
                                {chat.error}
                            </Alert>
                        ) : null}
                        {locked ? (
                            <Alert variant="warning" title="Assistent gesperrt">
                                Er verwendet das Modell «{locked.name}». Es ist
                                nur für bestimmte Gruppen freigegeben. Fragen
                                Sie die Administration oder beginnen Sie eine
                                Unterhaltung ohne Assistenten.
                            </Alert>
                        ) : !model ? (
                            <Alert
                                variant="warning"
                                title={
                                    chosen
                                        ? `«${chosen.name}» ist gesperrt`
                                        : 'Kein Modell verfügbar'
                                }
                            >
                                {chosen
                                    ? `${chosen.levels[level].reason} ${auth.can['models.choose'] ? 'Wählen Sie ein anderes Modell oder fragen Sie die Administration.' : 'Fragen Sie die Administration.'}`
                                    : `Für «${LEVEL_LABEL[level]}» steht Ihnen kein Modell zur Verfügung. ${
                                          auth.can['administration.access']
                                              ? 'Prüfen Sie unter Verwaltung › Modelle und › Betriebsorte, was eingeschaltet und freigegeben ist.'
                                              : 'Wählen Sie eine andere Schutzstufe oder fragen Sie die Administration.'
                                      }`}
                            </Alert>
                        ) : null}
                        {hasImage && !model?.capabilities.includes('vision') ? (
                            <Alert variant="warning">
                                Dieses Modell versteht keine Bilder. Wählen Sie
                                ein Modell mit Bildverständnis.
                            </Alert>
                        ) : null}
                        <ChatSettings
                            chat={chat}
                            props={props}
                            can={auth.can}
                        />
                        <Files chat={chat} />
                        <ChatComposer
                            value={chat.draft}
                            onChange={chat.setDraft}
                            onSend={(text) => void chat.ask(text)}
                            busy={chat.busy}
                            onStop={chat.stop}
                            maxLength={props.limits.characters}
                            suggestions={
                                count === 0
                                    ? props.assistant
                                        ? props.assistant.starters
                                        : SUGGESTIONS
                                    : undefined
                            }
                            hint={
                                props.showErrorNotice
                                    ? 'KI kann sich irren. Bitte prüfen.'
                                    : undefined
                            }
                        />
                    </div>
                    <div ref={end} />
                </div>
            </div>
            <Sheet
                open={list}
                onOpenChange={setList}
                title="Unterhaltungen"
                side="left"
            >
                <ConversationList chat={chat} />
            </Sheet>
            <Suspicion chat={chat} props={props} />
        </>
    );
}

/** Hinweis auf die Transkription, deren Text jede Frage begleitet. */
function Origin({
    source,
}: {
    source: NonNullable<Conversation['transcription']>;
}) {
    return (
        <Alert
            variant="info"
            title={
                source.has_text
                    ? 'Das Modell kennt den Text der Aufnahme'
                    : 'Der Text der Aufnahme ist gelöscht'
            }
        >
            Transkription:{' '}
            <Link
                href={`/transkription/${source.id}`}
                className="underline underline-offset-4"
            >
                {source.title}
            </Link>
            .{' '}
            {source.has_text
                ? 'Prüfen Sie Namen und Zahlen, die Umwandlung macht Fehler.'
                : 'Die Frist von 30 Tagen ist abgelaufen. Neue Fragen beantwortet das Modell ohne ihn.'}
        </Alert>
    );
}

function Intro({ props }: { props: ChatProps }) {
    return (
        <div className="flex flex-1 flex-col justify-center gap-3 py-8 text-center">
            <p className="text-lg font-medium">
                {props.assistant?.description ?? 'Womit kann ich helfen?'}
            </p>
            <p className="mx-auto max-w-prose text-sm text-muted-foreground">
                Wählen Sie zuerst die Schutzstufe: Sie bestimmt, wo Ihre Eingabe
                verarbeitet wird. Unterhaltungen sehen nur Sie. Nach{' '}
                {props.retentionDays} Tagen ohne Änderung werden sie gelöscht,
                angeheftete ein Jahr nach der letzten Nachricht.
            </p>
        </div>
    );
}

function Entry({
    entry,
    chat,
    last,
}: {
    entry: ChatEntry;
    chat: Chat;
    last: boolean;
}) {
    const streaming = entry.id === 'neu-assistant';
    const prefix = `quelle-${entry.id}`;
    if (entry.role === 'user') {
        return (
            <ChatMessage
                role="user"
                author="Sie"
                time={formatDateTime(entry.created_at)}
            >
                <p className="wrap-anywhere whitespace-pre-wrap">
                    {entry.content}
                </p>
                {entry.attachments.length > 0 ? (
                    <ul className="mt-2 flex flex-col gap-1 text-sm">
                        {entry.attachments.map((file) => (
                            <li key={file.id}>
                                <a
                                    className="underline underline-offset-4"
                                    href={`/api/v1/me/attachments/${file.id}/content`}
                                    download
                                >
                                    {file.file_name}
                                </a>
                            </li>
                        ))}
                    </ul>
                ) : null}
            </ChatMessage>
        );
    }
    const rating = entry.feedback;

    return (
        <ChatMessage
            role="assistant"
            author={entry.model ?? 'KI'}
            time={streaming ? undefined : formatDateTime(entry.created_at)}
            status={
                streaming
                    ? 'streaming'
                    : entry.finish_reason === 'stopped'
                      ? 'stopped'
                      : entry.finish_reason === 'error'
                        ? 'error'
                        : 'done'
            }
            footer={
                <div className="flex flex-col gap-2">
                    {entry.sources.length > 0 ? (
                        <SourceList
                            idPrefix={prefix}
                            sources={entry.sources.map((source) => ({
                                id: String(source.number),
                                title: source.title,
                                kind: source.location ?? undefined,
                                href: source.url ?? undefined,
                            }))}
                        />
                    ) : null}
                    {entry.finish_reason === 'length' ? (
                        <p className="text-xs text-muted-foreground">
                            Die Antwort hat die grösste Länge erreicht und ist
                            abgeschnitten.
                        </p>
                    ) : null}
                    {entry.endpoint || entry.tools_used.length > 0 ? (
                        <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                            {entry.endpoint ? (
                                <ProcessingBadge
                                    location={entry.endpoint.place}
                                    provider={entry.endpoint.label}
                                />
                            ) : null}
                            {entry.tools_used.length > 0 ? (
                                <span>
                                    Verwendet: {entry.tools_used.join(', ')}
                                </span>
                            ) : null}
                        </div>
                    ) : null}
                </div>
            }
            actions={
                <ChatResponseActions
                    streaming={streaming}
                    onStop={chat.stop}
                    copyText={entry.content}
                    onRegenerate={
                        last && !chat.busy
                            ? () => void chat.regenerate()
                            : undefined
                    }
                    rating={
                        rating
                            ? {
                                  value:
                                      rating.value === 'helpful'
                                          ? 'gut'
                                          : 'schlecht',
                                  comment: rating.comment ?? undefined,
                              }
                            : null
                    }
                    onRate={(next) =>
                        void chat.rate(
                            entry,
                            next
                                ? next.value === 'gut'
                                    ? 'helpful'
                                    : 'not_helpful'
                                : null,
                            RATING_REASONS.indexOf(next?.reason ?? ''),
                            next?.comment,
                        )
                    }
                />
            }
        >
            {entry.content === '' && streaming ? (
                <Spinner label="Antwort wird vorbereitet" showLabel size="sm" />
            ) : (
                <Answer
                    source={entry.content}
                    idPrefix={prefix}
                    titles={entry.sources.map((source) => source.title)}
                />
            )}
        </ChatMessage>
    );
}

function Files({ chat }: { chat: Chat }) {
    if (chat.files.length + chat.uploading.length === 0) {
        return null;
    }

    return (
        <ul aria-label="Anhänge" className="grid gap-2 sm:grid-cols-2">
            {chat.files.map((file) => (
                <li key={file.id}>
                    <Attachment
                        file={{
                            name: file.file_name,
                            size: file.size_bytes,
                            type: file.mime_type,
                        }}
                        error={
                            file.has_text
                                ? undefined
                                : 'Kein lesbarer Text, vielleicht ein Scan'
                        }
                        onRemove={() => chat.removeFile(file.id)}
                    />
                </li>
            ))}
            {chat.uploading.map((name, index) => (
                <li key={`${name}-${index}`}>
                    <Spinner label={`«${name}» wird geladen`} showLabel />
                </li>
            ))}
        </ul>
    );
}

/** Vor dem Senden: mögliche Personendaten in der Eingabe, im Verlauf oder in gefundenen Abschnitten. */
function Suspicion({ chat, props }: { chat: Chat; props: ChatProps }) {
    const { suspicion } = chat;
    const passages = suspicion?.passages;
    const kind = suspicion?.kind ?? 'input';
    const available =
        suspicion !== null &&
        activeModel(
            props,
            suspicion.level,
            chat.settings,
            usesImages(chat, props),
        ) !== undefined;
    const current = LEVEL_LABEL[chat.settings.level];

    return (
        <Dialog
            open={suspicion !== null}
            onOpenChange={(open) => !open && chat.setSuspicion(null)}
            title="Mögliche Personendaten"
            description={
                {
                    input: `Ihre Eingabe ist als «${current}» eingestuft, enthält aber möglicherweise Personendaten.`,
                    history: `Mit Ihrer Frage geht auch der bisherige Verlauf an diesen Anbieter: ${passages?.endpoint}. Teile, die er noch nicht erhalten hat, enthalten möglicherweise Personendaten. Die Unterhaltung ist als «${current}» eingestuft.`,
                    sources: `Zu Ihrer Frage wurden Abschnitte im Wissen gefunden, die möglicherweise Personendaten enthalten. Die Unterhaltung ist als «${current}» eingestuft. Die Antwort schreibt: ${passages?.endpoint}.`,
                }[kind]
            }
            footer={
                suspicion ? (
                    <div className="flex w-full flex-col gap-2">
                        {available ? (
                            <Button
                                icon={<ShieldAlert />}
                                onClick={() =>
                                    chat.resume(suspicion, {
                                        level: suspicion.level,
                                    })
                                }
                            >
                                Stufe erhöhen und senden
                            </Button>
                        ) : null}
                        {kind === 'sources' ? (
                            <Button
                                variant={available ? 'outline' : 'default'}
                                onClick={() =>
                                    chat.resume(suspicion, { flagged: 'omit' })
                                }
                            >
                                Ohne diese Abschnitte senden
                            </Button>
                        ) : null}
                        <Button
                            variant="outline"
                            onClick={() =>
                                chat.resume(
                                    suspicion,
                                    {
                                        input: { confirmed: true },
                                        history: {
                                            historyFor: passages?.endpointId,
                                        },
                                        sources: { flagged: 'send' as const },
                                    }[kind],
                                )
                            }
                        >
                            {
                                {
                                    input: 'Es sind keine, senden',
                                    history:
                                        'Unbedenklich, mit dem Verlauf senden',
                                    sources:
                                        'Unbedenklich, mit den Abschnitten senden',
                                }[kind]
                            }
                        </Button>
                    </div>
                ) : null
            }
        >
            <p className="text-sm">Gefunden wurde:</p>
            <ul className="mt-1 list-disc pl-5 text-sm">
                {suspicion?.findings.map((finding) => (
                    <li key={finding}>{finding}</li>
                ))}
            </ul>
            {passages ? (
                <ul
                    aria-label="Gefundene Stellen"
                    tabIndex={0}
                    className="mt-3 flex max-h-56 flex-col gap-2 overflow-y-auto text-sm wrap-anywhere"
                >
                    {passages.labels.map((label, index) => (
                        <li key={index} className="rounded-md border p-2">
                            <span className="block font-medium">{label}</span>
                            <span className="whitespace-pre-line">
                                {passages.texts[index]}
                            </span>
                        </li>
                    ))}
                </ul>
            ) : null}
            <p className="mt-3 text-sm text-muted-foreground">
                {available
                    ? `Passend ist «${LEVEL_LABEL[suspicion.level]}». Damit geht ${passages ? 'alles' : 'die Eingabe'} nur an Orte, die dafür freigegeben sind.`
                    : `Für die passende Schutzstufe steht Ihnen kein Modell zur Verfügung. ${{ input: 'Entfernen Sie die Angaben aus dem Text.', history: 'Sind es Personendaten, beginnen Sie eine neue Unterhaltung ohne diese Angaben.', sources: 'Lassen Sie die Abschnitte weg, wenn es Personendaten sind.' }[kind]}`}
            </p>
        </Dialog>
    );
}

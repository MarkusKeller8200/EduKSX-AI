import { useEffect, useRef, useState } from 'react';
import type {
    ChatEntry,
    ChatProps,
    Conversation,
    ConversationSummary,
    ModelPurpose,
    Source,
    UploadedFile,
} from '@/chat/types';
import { ApiError, getJson, readEvents, send, sendJson } from '@/lib/api';
import type { Level } from '@/types/shared';

export type Settings = {
    level: Level;
    modelId: string | null;
    purpose: ModelPurpose | null;
    collectionIds: string[];
    webSearch: boolean;
};

/** Rückfrage vor dem Senden: zur eigenen Eingabe, zum bisherigen Verlauf oder zu Abschnitten aus dem Wissen. */
export type Suspicion = {
    findings: string[];
    level: Level;
    text: string;
    confirmed: boolean;
    historyFor: string | null;
    kind: 'input' | 'history' | 'sources';
    passages: {
        labels: string[];
        texts: string[];
        endpoint: string;
        endpointId: string;
    } | null;
    regenerate: boolean;
};

type SendOptions = {
    confirmed?: boolean;
    level?: Level;
    flagged?: 'send' | 'omit';
    /** Betriebsort, für den die Person den Verlauf freigegeben hat */
    historyFor?: string | null;
};

const SUSPICIOUS: Record<string, Suspicion['kind']> = {
    personal_data_suspected: 'input',
    personal_data_in_history: 'history',
    personal_data_in_sources: 'sources',
};

const suspicionFrom = (
    error: ApiError,
    text: string,
    options: SendOptions,
    regenerate: boolean,
): Suspicion => {
    const kind = SUSPICIOUS[error.code];
    const list = (key: string) => (error.errors[key] as string[]) ?? [];

    return {
        findings: list('findings'),
        level: (list('recommended_level')[0] as Level) ?? 'confidential',
        text,
        confirmed: options.confirmed ?? false,
        historyFor: options.historyFor ?? null,
        kind,
        passages:
            kind !== 'input'
                ? {
                      labels: list('files'),
                      texts: list('texts'),
                      endpoint: list('endpoint')[0] ?? '',
                      endpointId: list('endpoint_id')[0] ?? '',
                  }
                : null,
        regenerate,
    };
};

const API = '/api/v1/me';
const RATING_CODES = ['wrong', 'incomplete', 'not_useful', 'tone', 'other'];

const message = (error: unknown): string =>
    error instanceof ApiError
        ? error.message
        : 'Das hat nicht geklappt. Bitte nochmals versuchen.';

const pending = (
    role: ChatEntry['role'],
    content: string,
    attachments: UploadedFile[] = [],
): ChatEntry => ({
    id: `neu-${role}`,
    role,
    content,
    created_at: new Date().toISOString(),
    model: null,
    endpoint: null,
    tools_used: [],
    finish_reason: null,
    feedback: null,
    attachments,
    sources: [],
});

/** Zustand einer Unterhaltung: Einstellungen, Nachrichten und Ereignisstrom der Antwort. */
export function useChat(props: ChatProps, mayChoose: boolean) {
    const [conversation, setConversation] = useState(props.conversation);
    const [conversations, setConversations] = useState(props.conversations);
    const [messages, setMessages] = useState(props.messages);
    const [settings, setSettings] = useState<Settings>({
        level:
            props.conversation?.protection_level ??
            props.assistant?.protection_level ??
            props.defaultLevel,
        // ohne das Recht «Modell wählen» zählt eine frühere Wahl auch auf dem Server nicht mehr
        modelId: mayChoose ? (props.conversation?.model_id ?? null) : null,
        purpose: mayChoose ? (props.conversation?.model_purpose ?? null) : null,
        collectionIds: props.conversation?.collection_ids ?? [],
        webSearch:
            props.conversation?.web_search ??
            props.assistant?.web_search ??
            false,
    });
    const [draft, setDraft] = useState('');
    const [files, setFiles] = useState<UploadedFile[]>([]);
    const [uploading, setUploading] = useState<string[]>([]);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [suspicion, setSuspicion] = useState<Suspicion | null>(null);
    const abort = useRef<AbortController | null>(null);

    // Seite verlassen beendet die Antwort; der Server speichert, was bis dahin da ist
    useEffect(() => () => abort.current?.abort(), []);

    const remember = (next: Conversation): void => {
        setConversation(next);
        setConversations((all) => [
            next,
            ...all.filter((entry) => entry.id !== next.id),
        ]);
    };

    const change = async (patch: Partial<Settings>): Promise<boolean> => {
        const before = settings;
        setError(null);
        setSettings({ ...settings, ...patch });
        if (!conversation) {
            return true;
        }
        try {
            const { data } = await sendJson<{ data: Conversation }>(
                'PATCH',
                `${API}/conversations/${conversation.id}`,
                {
                    ...(patch.level ? { protection_level: patch.level } : {}),
                    ...('modelId' in patch ? { model_id: patch.modelId } : {}),
                    ...('purpose' in patch
                        ? { model_purpose: patch.purpose }
                        : {}),
                    ...(patch.collectionIds
                        ? { collection_ids: patch.collectionIds }
                        : {}),
                    ...(patch.webSearch !== undefined
                        ? { web_search: patch.webSearch }
                        : {}),
                },
            );
            remember(data);

            return true;
        } catch (reason) {
            setSettings(before);
            setError(message(reason));

            return false;
        }
    };

    const start = async (level: Level): Promise<Conversation> => {
        const { data } = await sendJson<{ data: Conversation }>(
            'POST',
            `${API}/conversations`,
            {
                protection_level: level,
                model_id: settings.modelId,
                model_purpose: settings.purpose,
                assistant_id: props.assistant?.id ?? null,
                collection_ids: settings.collectionIds,
                web_search: settings.webSearch && level === 'public',
            },
        );
        remember(data);
        // Adresse ohne neuen Seitenaufruf: Neu laden öffnet danach diese Unterhaltung
        window.history.replaceState(
            window.history.state,
            '',
            `/chat/${data.id}`,
        );

        return data;
    };

    const listen = async (
        id: string,
        path: string,
        body: unknown,
        onStart: () => void,
    ): Promise<void> => {
        const controller = new AbortController();
        abort.current = controller;
        let text = '';
        let frame = 0;
        const show = (patch: Partial<ChatEntry>): void =>
            setMessages((all) =>
                all.map((entry) =>
                    entry.id === 'neu-assistant'
                        ? { ...entry, ...patch }
                        : entry,
                ),
            );
        try {
            const response = await send(
                'POST',
                `${API}/conversations/${id}/${path}`,
                body,
                { signal: controller.signal, accept: 'text/event-stream' },
            );
            onStart();
            await readEvents(response, (event, data) => {
                if (event === 'start') {
                    const question = data.question as ChatEntry;
                    setMessages((all) =>
                        all.map((entry) =>
                            entry.id === 'neu-user' ? question : entry,
                        ),
                    );
                } else if (event === 'sources') {
                    show({ sources: data.sources as Source[] });
                } else if (event === 'delta') {
                    text += data.text as string;
                    // höchstens einmal je Bild zeichnen, auch wenn viele kleine Stücke kommen
                    frame ||= requestAnimationFrame(() => {
                        frame = 0;
                        show({ content: text });
                    });
                } else if (event === 'done') {
                    cancelAnimationFrame(frame);
                    const answer = data.message as ChatEntry;
                    setMessages((all) =>
                        all.map((entry) =>
                            entry.id === 'neu-assistant' ? answer : entry,
                        ),
                    );
                } else if (event === 'error') {
                    setError(data.message as string);
                }
            });
        } finally {
            cancelAnimationFrame(frame);
            abort.current = null;
        }
    };

    /** Stand vom Server holen, zum Beispiel nach dem Abbrechen. */
    const reload = async (id: string): Promise<void> => {
        for (let attempt = 0; attempt < 6; attempt++) {
            const [{ data }, detail] = await Promise.all([
                getJson<{ data: ChatEntry[] }>(
                    `${API}/conversations/${id}/messages?limit=200`,
                ),
                getJson<{ data: Conversation }>(`${API}/conversations/${id}`),
            ]);
            remember(detail.data);
            if (data.at(-1)?.role === 'assistant' || attempt === 5) {
                setMessages(data);

                return;
            }
            await new Promise((resolve) => setTimeout(resolve, 700));
        }
    };

    const ask = async (
        text: string,
        options: SendOptions = {},
    ): Promise<void> => {
        const content = text.trim();
        if (busy || content === '' || uploading.length > 0) {
            return;
        }
        setSuspicion(null);
        setError(null);
        setBusy(true);
        const attached = files;
        const before = messages;
        let current = conversation;
        let started = false;
        try {
            if (!current) {
                current = await start(options.level ?? settings.level);
            } else if (options.level && options.level !== settings.level) {
                if (!(await change({ level: options.level }))) {
                    return;
                }
            }
            if (options.level) {
                const level = options.level;
                setSettings((all) => ({ ...all, level, webSearch: false }));
            }
            setMessages([
                ...before,
                pending('user', content, attached),
                pending('assistant', ''),
            ]);
            await listen(
                current.id,
                'messages',
                {
                    content,
                    attachment_ids: attached.map((file) => file.id),
                    personal_data_confirmed: options.confirmed ?? false,
                    flagged_sources: options.flagged ?? null,
                    history_confirmed_for: options.historyFor ?? null,
                },
                () => {
                    started = true;
                    setDraft('');
                    setFiles([]);
                },
            );
            await reload(current.id);
        } catch (reason) {
            if (reason instanceof DOMException && current) {
                await reload(current.id).catch(() => undefined);
            } else if (
                reason instanceof ApiError &&
                reason.code in SUSPICIOUS
            ) {
                setMessages(before);
                setSuspicion(suspicionFrom(reason, content, options, false));
            } else {
                setError(message(reason));
                if (started && current) {
                    await reload(current.id).catch(() => undefined);
                } else {
                    setMessages(before);
                }
            }
        } finally {
            setBusy(false);
        }
    };

    const regenerate = async (options: SendOptions = {}): Promise<void> => {
        if (busy || !conversation) {
            return;
        }
        const before = messages;
        setSuspicion(null);
        setError(null);
        setBusy(true);
        if (options.level && options.level !== settings.level) {
            if (!(await change({ level: options.level }))) {
                setBusy(false);

                return;
            }
            setSettings((all) => ({ ...all, webSearch: false }));
        }
        setMessages([
            ...(before.at(-1)?.role === 'assistant'
                ? before.slice(0, -1)
                : before),
            pending('assistant', ''),
        ]);
        try {
            await listen(
                conversation.id,
                'regenerate',
                {
                    flagged_sources: options.flagged ?? null,
                    history_confirmed_for: options.historyFor ?? null,
                },
                () => undefined,
            );
            await reload(conversation.id);
        } catch (reason) {
            if (reason instanceof ApiError && reason.code in SUSPICIOUS) {
                setSuspicion(suspicionFrom(reason, '', options, true));
            } else if (!(reason instanceof DOMException)) {
                setError(message(reason));
            }
            await reload(conversation.id).catch(() => setMessages(before));
        } finally {
            setBusy(false);
        }
    };

    /** Nach der Rückfrage weiter, mit dem Entscheid der Person. */
    const resume = (from: Suspicion, options: SendOptions): void => {
        const all = {
            confirmed: from.confirmed,
            historyFor: from.historyFor,
            ...options,
        };
        void (from.regenerate ? regenerate(all) : ask(from.text, all));
    };

    const upload = async (list: File[]): Promise<void> => {
        setError(null);
        for (const file of list) {
            if (file.size > props.limits.bytes) {
                setError(
                    `«${file.name}» ist zu gross. Möglich sind ${Math.floor(props.limits.bytes / 1024 / 1024)} MB.`,
                );
                continue;
            }
            setUploading((all) => [...all, file.name]);
            try {
                const body = new FormData();
                body.append('file', file);
                const { data } = await sendJson<{ data: UploadedFile }>(
                    'POST',
                    `${API}/attachments`,
                    body,
                );
                setFiles((all) => [...all, data]);
            } catch (reason) {
                setError(`«${file.name}»: ${message(reason)}`);
            } finally {
                setUploading((all) => {
                    const index = all.indexOf(file.name);

                    return all.filter((_, position) => position !== index);
                });
            }
        }
    };

    const removeFile = (id: string): void => {
        setFiles((all) => all.filter((file) => file.id !== id));
        void send('DELETE', `${API}/attachments/${id}`).catch(() => undefined);
    };

    const rate = async (
        entry: ChatEntry,
        value: 'helpful' | 'not_helpful' | null,
        reasonIndex: number,
        comment?: string,
    ): Promise<void> => {
        try {
            const { data } = await sendJson<{ data: ChatEntry }>(
                'PUT',
                `${API}/messages/${entry.id}/feedback`,
                {
                    value,
                    reason: RATING_CODES[reasonIndex] ?? null,
                    comment: comment || null,
                },
            );
            setMessages((all) =>
                all.map((item) => (item.id === data.id ? data : item)),
            );
        } catch (reason) {
            setError(message(reason));
        }
    };

    const edit = async (
        entry: ConversationSummary,
        patch: { title?: string; is_pinned?: boolean },
    ): Promise<void> => {
        try {
            const { data } = await sendJson<{ data: Conversation }>(
                'PATCH',
                `${API}/conversations/${entry.id}`,
                patch,
            );
            setConversations((all) =>
                all.map((item) => (item.id === data.id ? data : item)),
            );
            if (conversation?.id === data.id) {
                setConversation(data);
            }
        } catch (reason) {
            setError(message(reason));
        }
    };

    const remove = async (entry: ConversationSummary): Promise<boolean> => {
        try {
            await send('DELETE', `${API}/conversations/${entry.id}`);
            setConversations((all) =>
                all.filter((item) => item.id !== entry.id),
            );

            return true;
        } catch (reason) {
            setError(message(reason));

            return false;
        }
    };

    return {
        conversation,
        conversations,
        messages,
        settings,
        draft,
        files,
        uploading,
        busy,
        error,
        suspicion,
        setDraft,
        setError,
        setSuspicion,
        change,
        ask,
        regenerate,
        resume,
        stop: () => abort.current?.abort(),
        upload,
        removeFile,
        rate,
        edit,
        remove,
    };
}

export type Chat = ReturnType<typeof useChat>;

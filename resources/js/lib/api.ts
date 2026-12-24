/** Aufrufe der API (openapi/ai-v1.json): gleiche Herkunft, CSRF-Schutz über das Cookie XSRF-TOKEN. */
export class ApiError extends Error {
    constructor(
        readonly status: number,
        readonly code: string,
        message: string,
        readonly errors: Record<string, unknown> = {},
    ) {
        super(message);
    }
}

function xsrfToken(): string {
    const entry = document.cookie
        .split('; ')
        .find((part) => part.startsWith('XSRF-TOKEN='));

    return entry ? decodeURIComponent(entry.slice('XSRF-TOKEN='.length)) : '';
}

export async function send(
    method: string,
    path: string,
    body?: unknown,
    options: { signal?: AbortSignal; accept?: string } = {},
): Promise<Response> {
    const form = body instanceof FormData;
    let response: Response;
    try {
        response = await fetch(path, {
            method,
            credentials: 'same-origin',
            cache: 'no-store',
            signal: options.signal,
            headers: {
                Accept: options.accept ?? 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
                ...(body !== undefined && !form
                    ? { 'Content-Type': 'application/json' }
                    : {}),
            },
            body: form
                ? body
                : body !== undefined
                  ? JSON.stringify(body)
                  : undefined,
        });
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') {
            throw error;
        }
        throw new ApiError(
            0,
            'offline',
            'Keine Verbindung zum Server. Prüfen Sie das Netz und versuchen Sie es nochmals.',
        );
    }
    if (!response.ok) {
        throw await problem(response);
    }

    return response;
}

async function problem(response: Response): Promise<ApiError> {
    if (response.status === 401 || response.status === 419) {
        return new ApiError(
            response.status,
            'signed_out',
            'Ihre Sitzung ist abgelaufen. Laden Sie die Seite neu und melden Sie sich an.',
        );
    }
    if (response.status === 413) {
        return new ApiError(413, 'too_large', 'Die Datei ist zu gross.');
    }
    const data = (await response.json().catch(() => ({}))) as {
        code?: string;
        detail?: string;
        title?: string;
        message?: string;
        errors?: Record<string, unknown>;
    };

    return new ApiError(
        response.status,
        data.code ?? 'error',
        response.status === 429 && data.code !== 'usage_limit_reached'
            ? 'Zu viele Anfragen. Bitte in einer Minute nochmals.'
            : (firstError(data.errors) ??
                  data.detail ??
                  data.message ??
                  'Das hat nicht geklappt. Bitte nochmals versuchen.'),
        data.errors ?? {},
    );
}

/** Erste Meldung der Prüfung (`errors: {feld: [text]}`), wenn vorhanden. */
function firstError(errors?: Record<string, unknown>): string | null {
    for (const value of Object.values(errors ?? {})) {
        const first: unknown = Array.isArray(value) ? value[0] : null;
        if (typeof first === 'string') {
            return first;
        }
        if (first && typeof first === 'object' && 'detail' in first) {
            return String(first.detail);
        }
    }

    return null;
}

export async function getJson<T>(path: string): Promise<T> {
    return (await (await send('GET', path)).json()) as T;
}

export async function sendJson<T>(
    method: string,
    path: string,
    body?: unknown,
): Promise<T> {
    return (await (await send(method, path, body)).json()) as T;
}

/** Ereignisstrom lesen: ruft `onEvent` je Ereignis auf. */
export async function readEvents(
    response: Response,
    onEvent: (event: string, data: Record<string, unknown>) => void,
): Promise<void> {
    const reader = response.body?.getReader();
    if (!reader) {
        return;
    }
    const decoder = new TextDecoder();
    let buffer = '';
    for (;;) {
        const { done, value } = await reader.read();
        buffer += decoder.decode(value, { stream: !done });
        let end = buffer.indexOf('\n\n');
        while (end >= 0) {
            const block = buffer.slice(0, end);
            buffer = buffer.slice(end + 2);
            const event = /^event: (.+)$/m.exec(block)?.[1];
            const data = /^data: (.+)$/m.exec(block)?.[1];
            if (event && data) {
                onEvent(event, JSON.parse(data) as Record<string, unknown>);
            }
            end = buffer.indexOf('\n\n');
        }
        if (done) {
            return;
        }
    }
}

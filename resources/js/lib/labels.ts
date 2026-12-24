import type { Level, Scope } from '@/types/shared';

export const LEVELS: Level[] = [
    'public',
    'internal',
    'confidential',
    'sensitive',
];

export const LEVEL_LABEL: Record<Level, string> = {
    public: 'Öffentlich',
    internal: 'Intern',
    confidential: 'Vertraulich',
    sensitive: 'Besonders schützenswert',
};

export const LEVEL_HINT: Record<Level, string> = {
    public: 'Für alle bestimmt, zum Beispiel Texte der Website',
    internal: 'Für Mitarbeitende, ohne Personendaten',
    confidential: 'Personendaten, zum Beispiel Briefe an Eltern',
    sensitive: 'Gesundheit, Massnahmen, Sonderpädagogik',
};

export const levelAllows = (level: Level, content: Level): boolean =>
    LEVELS.indexOf(level) >= LEVELS.indexOf(content);

export const SCOPE_LABEL: Record<Scope, string> = {
    private: 'Nur ich',
    groups: 'Gruppen',
    organization: 'Ganze Organisation',
};

export const CAPABILITY_LABEL: Record<string, string> = {
    text: 'Text',
    reasoning: 'Schlussfolgern',
    code: 'Programmieren',
    vision: 'Bilder',
    multilingual: 'Mehrsprachig',
    fast: 'Schnell',
    tools: 'Werkzeuge',
    embedding: 'Suchindex',
    speech: 'Sprache',
};

export const PURPOSE_LABEL: Record<string, string> = {
    chat: 'Chat',
    embedding: 'Suchindex',
    transcription: 'Transkription',
};

export const KIND_LABEL: Record<string, string> = {
    internal: 'Interner Server',
    ch_api: 'Schweizer Anbieter (API)',
    ch_gpu: 'Schweizer GPU-Server',
    foreign: 'Ausserhalb der Schweiz',
};

export const DPA_LABEL: Record<string, string> = {
    not_needed: 'Nicht nötig (eigener Betrieb)',
    open: 'Offen',
    in_review: 'In Prüfung',
    signed: 'Abgeschlossen',
};

export const APPROVAL_LABEL: Record<string, string> = {
    in_review: 'In Prüfung',
    approved: 'Freigegeben',
    rejected: 'Abgelehnt',
};

export const TOOL_KIND_LABEL: Record<string, string> = {
    web_search: 'Websuche (SearXNG)',
    eduksx: 'EduKSX-Modul (MCP)',
    mcp: 'Anderer MCP-Server',
};

const options = (labels: Record<string, string>) =>
    Object.entries(labels).map(([value, label]) => ({ value, label }));
export const LEVEL_OPTIONS = options(LEVEL_LABEL);
export const KIND_OPTIONS = options(KIND_LABEL);
export const DPA_OPTIONS = options(DPA_LABEL);
export const APPROVAL_OPTIONS = options(APPROVAL_LABEL);
export const TOOL_KIND_OPTIONS = options(TOOL_KIND_LABEL);
export const PURPOSE_OPTIONS = options(PURPOSE_LABEL);

const date = new Intl.DateTimeFormat('de-CH', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
});
const time = new Intl.DateTimeFormat('de-CH', {
    hour: '2-digit',
    minute: '2-digit',
});
const number = new Intl.NumberFormat('de-CH');

export const formatDate = (iso: string): string => date.format(new Date(iso));
export const formatDateTime = (iso: string): string =>
    `${formatDate(iso)}, ${time.format(new Date(iso))}`;
export const formatNumber = (value: number): string => number.format(value);

export const count = (value: number, one: string, many: string): string =>
    `${formatNumber(value)} ${value === 1 ? one : many}`;

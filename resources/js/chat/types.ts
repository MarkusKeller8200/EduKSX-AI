import type { CollectionOption, Level, ModelChoice } from '@/types/shared';

export type ModelPurpose = 'text' | 'reasoning' | 'code' | 'fast';

export type ConversationSummary = {
    id: string;
    title: string;
    protection_level: Level;
    is_pinned: boolean;
    is_pinnable: boolean;
    pinned_until: string | null;
    last_activity_at: string;
};

export type Conversation = ConversationSummary & {
    model_id: string | null;
    model_purpose: ModelPurpose | null;
    assistant: {
        id: string;
        name: string;
        symbol: string | null;
        protection_level: Level;
    } | null;
    transcription: { id: string; title: string; has_text: boolean } | null;
    collection_ids: string[];
    web_search: boolean;
    has_messages: boolean;
};

export type UploadedFile = {
    id: string;
    file_name: string;
    mime_type: string;
    size_bytes: number;
    has_text: boolean;
};

export type Source = {
    number: number;
    title: string;
    location: string | null;
    url: string | null;
};

export type ChatEntry = {
    id: string;
    role: 'user' | 'assistant';
    content: string;
    created_at: string;
    model: string | null;
    endpoint: { label: string; place: 'lokal' | 'schweiz' | 'ausland' } | null;
    tools_used: string[];
    finish_reason: 'complete' | 'length' | 'stopped' | 'error' | null;
    feedback: {
        value: 'helpful' | 'not_helpful';
        reason: string | null;
        comment: string | null;
    } | null;
    attachments: UploadedFile[];
    sources: Source[];
};

export type ChatProps = {
    conversations: ConversationSummary[];
    conversation: Conversation | null;
    messages: ChatEntry[];
    assistant: {
        id: string;
        name: string;
        symbol: string | null;
        description: string | null;
        starters: string[];
        protection_level: Level;
        model_id: string | null;
        web_search: boolean;
    } | null;
    models: ModelChoice[];
    /** Was «Auto» und die Zwecke je Stufe wählen, ohne und mit Bildern */
    picks: Record<
        'auto' | ModelPurpose,
        Record<Level, { text: string | null; images: string | null }>
    >;
    purposes: Record<ModelPurpose, string>;
    collections: CollectionOption[];
    defaultLevel: Level;
    showErrorNotice: boolean;
    retentionDays: number;
    webSearch: boolean;
    limits: {
        characters: number;
        attachments: number;
        bytes: number;
        images: string[];
    };
};

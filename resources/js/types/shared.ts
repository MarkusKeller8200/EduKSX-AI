import type { AppFooterProps, ModuleLink } from '@eduksx/ui';

export type Ability =
    | 'conversations.write'
    | 'attachments.write'
    | 'transcriptions.write'
    | 'web_search.use'
    | 'models.choose'
    | 'assistants.write'
    | 'assistants.share'
    | 'knowledge.write'
    | 'knowledge.share'
    | 'confidential_data.process'
    | 'administration.access'
    | 'accounts.restrict_processing'
    | 'accounts.confirm_lift';

export type Can = Record<Ability, boolean>;

export type SharedProps = {
    auth: {
        user: { id: string; name: string; role: string };
        can: Can;
    } | null;
    restrictionNotice: {
        reviews: number;
        requests: number;
        href: string;
    } | null;
    organization: string | null;
    /** Module für den Wechsel in der Kopfzeile; leer = kein Knopf */
    modules: ModuleLink[];
    demo: boolean;
    flash: { status: string | null; error: string | null };
    footer: Omit<AppFooterProps, 'widthClassName' | 'className'>;
    errors: Record<string, string>;
};

export type Level = 'public' | 'internal' | 'confidential' | 'sensitive';
export type Scope = 'private' | 'groups' | 'organization';
export type Option = { id: string; name: string };
export type CollectionOption = Option & { protection_level: Level };

export type ModelChoice = {
    id: string;
    name: string;
    description: string | null;
    origin: string | null;
    capabilities: string[];
    is_permitted: boolean;
    is_favorite: boolean;
    is_default: boolean;
    levels: Record<
        Level,
        {
            allowed: boolean;
            reason?: string;
            endpoint?: string;
            place?: 'lokal' | 'schweiz' | 'ausland';
        }
    >;
};

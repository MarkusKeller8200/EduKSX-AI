import { navigation } from '@/lib/nav';
import type { Can } from '@/types/shared';

/**
 * Sitemap nach EduKSX-Architektur, KONZEPT-MODULVORLAGE §4.5 (S1–S7): aus den Menüdaten, dazu von Hand die Seiten ohne
 * eigenen Menüpunkt. Sobald EduKSX-UI den Baustein `Sitemap` veröffentlicht, kommt die Darstellung von dort.
 * Neue Seite? Hier eintragen, sonst scheitert tests/Feature/SitemapTest.php.
 */
export type SitemapPage = {
    /** Adresse wie in routes/web.php; mit Platzhalter ist sie kein Link */
    path: string;
    label: string;
    /** Seite, über die man hinkommt */
    via?: string;
    /** Recht der Route, falls strenger als beim Menüpunkt */
    right?: string;
};

export type SitemapGroup = { label: string; items: SitemapPage[] };

/** Seiten ohne Menüpunkt je Menüadresse; sichtbar nur zusammen mit diesem Menüpunkt */
const PAGES: Record<string, SitemapPage[]> = {
    '/': [{ path: '/chat/{conversation}', label: 'Unterhaltung', via: 'Chat' }],
    '/assistenten': [
        {
            path: '/assistenten/neu',
            label: 'Neuer Assistent',
            right: 'assistants.write',
        },
        {
            path: '/assistenten/{assistant}/bearbeiten',
            label: 'Assistent bearbeiten',
            via: 'Assistenten',
            right: 'assistants.write',
        },
    ],
    '/wissen': [
        {
            path: '/wissen/neu',
            label: 'Neue Sammlung',
            right: 'knowledge.write',
        },
        {
            path: '/wissen/{collection}',
            label: 'Wissenssammlung',
            via: 'Wissen',
        },
        {
            path: '/wissen/{collection}/bearbeiten',
            label: 'Sammlung bearbeiten',
            via: 'Wissen',
            right: 'knowledge.write',
        },
    ],
    '/transkription': [
        {
            path: '/transkription/{transcription}',
            label: 'Text einer Aufnahme',
            via: 'Transkription',
        },
    ],
    '/admin/benutzer': [
        { path: '/admin/benutzer/neu', label: 'Neues Konto' },
        { path: '/admin/benutzer/{user}', label: 'Konto', via: 'Benutzer' },
    ],
    '/admin/modelle': [
        { path: '/admin/modelle/neu', label: 'Neues Modell' },
        { path: '/admin/modelle/{model}', label: 'Modell', via: 'Modelle' },
    ],
    '/admin/betriebsorte': [
        { path: '/admin/betriebsorte/neu', label: 'Neuer Betriebsort' },
        {
            path: '/admin/betriebsorte/{endpoint}',
            label: 'Betriebsort',
            via: 'Betriebsorte',
        },
    ],
    '/admin/werkzeuge': [
        { path: '/admin/werkzeuge/neu', label: 'Neues Werkzeug' },
        {
            path: '/admin/werkzeuge/{tool}',
            label: 'Werkzeug',
            via: 'Werkzeuge',
        },
    ],
};

const PUBLIC_PAGES: SitemapPage[] = [
    { path: '/impressum', label: 'Impressum' },
    { path: '/versionen', label: 'Versionen' },
    { path: '/entwickler', label: 'Entwicklung' },
    { path: '/api/docs', label: 'API' },
];

export function sitemap(can: Can | undefined): SitemapGroup[] {
    const groups = navigation(can).map((group) => ({
        label: String(group.label),
        items: (group.items ?? []).flatMap((item): SitemapPage[] => {
            const path = item.href ?? '/';

            return [
                { path, label: String(item.label) },
                ...(PAGES[path] ?? []).filter(
                    (page) => !page.right || can?.[page.right as keyof Can],
                ),
            ];
        }),
    }));

    return [
        ...groups,
        {
            label: 'Weitere Seiten',
            items: [
                ...(can?.['models.choose']
                    ? [{ path: '/konto/modelle', label: 'Meine Modelle' }]
                    : []),
                ...(can
                    ? [{ path: '/konto/daten', label: 'Meine Daten' }]
                    : []),
                can
                    ? { path: '/konto/sicherheit', label: 'Eigene Anmeldung' }
                    : { path: '/anmelden', label: 'Anmelden' },
                ...PUBLIC_PAGES,
            ],
        },
    ];
}

import { buildSitemap } from '@eduksx/ui';
import type { SitemapPage, SitemapSection } from '@eduksx/ui';
import { navigation } from '@/lib/nav';
import type { Can } from '@/types/shared';

/**
 * Sitemap nach EduKSX-Architektur, KONZEPT-MODULVORLAGE §4.5 (S1–S7): aus den Menüdaten, dazu von Hand die Seiten ohne
 * eigenen Menüpunkt. Neue Seite? Hier eintragen, sonst scheitert tests/Feature/SitemapTest.php.
 */
type Entry = {
    /** Adresse wie in routes/web.php; mit Platzhalter ist sie kein Link */
    path: string;
    label: string;
    /** Weg zur Seite, falls anders als über den Menüpunkt */
    via?: string;
    /** Recht der Route, falls strenger als beim Menüpunkt */
    right?: keyof Can;
};

/** Seiten ohne Menüpunkt je Menüadresse; sichtbar nur zusammen mit diesem Menüpunkt */
const PAGES: Record<string, Entry[]> = {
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
    '/einschraenkungen': [
        {
            path: '/einschraenkungen/{restriction}/widerruf',
            label: 'Widerruf zu einer Sitzung',
            via: 'Widerruf',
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

const PUBLIC_PAGES: Entry[] = [
    { path: '/impressum', label: 'Impressum' },
    { path: '/versionen', label: 'Versionen' },
    { path: '/entwickler', label: 'Entwicklung' },
    { path: '/api/docs', label: 'API' },
];

const page = (entry: Entry, via: string, can?: Can): SitemapPage => ({
    path: entry.path,
    label: entry.label,
    reach: 'link',
    via: entry.via ?? via,
    hidden: entry.right !== undefined && !can?.[entry.right],
});

export function sitemap(can: Can | undefined): SitemapSection[] {
    const groups = navigation(can);
    const pages = Object.fromEntries(
        groups
            .flatMap((group) => group.items ?? [])
            .map((item) => [
                item.id,
                (PAGES[item.href ?? ''] ?? []).map((entry) =>
                    page(entry, String(item.label), can),
                ),
            ]),
    );
    const more: Entry[] = [
        ...(can?.['models.choose']
            ? [{ path: '/konto/modelle', label: 'Meine Modelle' }]
            : []),
        ...(can
            ? [
                  { path: '/konto/daten', label: 'Meine Daten' },
                  { path: '/konto/rechte', label: 'Meine Rollen und Rechte' },
                  { path: '/konto/sicherheit', label: 'Konto und Sicherheit' },
              ]
            : [{ path: '/anmelden', label: 'Anmelden' }]),
    ];
    const section = (
        id: string,
        label: string,
        via: string,
        entries: Entry[],
    ): SitemapSection => ({
        id,
        label,
        nodes: entries.map((entry) => ({
            id: entry.path,
            label: entry.label,
            href: entry.path,
            reach: 'link',
            via,
            children: [],
        })),
    });

    return [
        ...buildSitemap(groups, pages),
        section('konto', can ? 'Konto' : 'Anmeldung', 'Menü der Person', more),
        section('oeffentlich', 'Öffentliche Seiten', 'Fusszeile', PUBLIC_PAGES),
    ];
}

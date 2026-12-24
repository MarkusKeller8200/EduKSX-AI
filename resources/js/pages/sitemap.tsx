import { Link, usePage } from '@inertiajs/react';
import { SearchField } from '@eduksx/ui';
import { useMemo, useState } from 'react';
import Page from '@/components/page';
import { navigation } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

type Entry = { href: string; label: string };

/** Alle Seiten nach dem Menü, nur was die Person öffnen darf; dazu die Seiten ohne eigenen Menüpunkt. */
export default function Sitemap() {
    const { auth } = usePage<SharedProps>().props;
    const [query, setQuery] = useState('');
    const groups = useMemo(() => {
        const can = auth?.can;
        const menu = navigation(can).map((group) => ({
            label: String(group.label),
            items: (group.items ?? []).map((item) => ({
                href: item.href ?? '/',
                label: String(item.label),
            })),
        }));
        const more: Entry[] = [
            ...(auth
                ? [{ href: '/konto/sicherheit', label: 'Eigene Anmeldung' }]
                : [{ href: '/anmelden', label: 'Anmelden' }]),
            ...(can?.['assistants.write']
                ? [{ href: '/assistenten/neu', label: 'Neuer Assistent' }]
                : []),
            ...(can?.['knowledge.write']
                ? [{ href: '/wissen/neu', label: 'Neue Sammlung' }]
                : []),
            { href: '/impressum', label: 'Impressum' },
            { href: '/versionen', label: 'Versionen' },
            { href: '/entwickler', label: 'Entwicklung' },
            { href: '/api/docs', label: 'API' },
        ];

        return [...menu, { label: 'Weitere Seiten', items: more }];
    }, [auth]);
    const needle = query.trim().toLocaleLowerCase('de-CH');
    const shown = groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) =>
                item.label.toLocaleLowerCase('de-CH').includes(needle),
            ),
        }))
        .filter((group) => group.items.length > 0);

    return (
        <Page title="Sitemap" description="Alle Seiten, die Sie öffnen können">
            <div className="max-w-md">
                <SearchField
                    value={query}
                    onValueChange={setQuery}
                    aria-label="Seite suchen"
                    placeholder="Seite suchen"
                />
            </div>
            <p role="status" className="sr-only">
                {shown.reduce((sum, group) => sum + group.items.length, 0)}{' '}
                Seiten
            </p>
            {shown.length === 0 ? <p>Keine Seite gefunden.</p> : null}
            <div className="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                {shown.map((group) => (
                    <section key={group.label}>
                        <h2 className="mb-2 font-semibold">{group.label}</h2>
                        <ul className="flex flex-col gap-1">
                            {group.items.map((item) => (
                                <li key={item.href}>
                                    <Link
                                        href={item.href}
                                        className="inline-block py-1 underline underline-offset-4"
                                    >
                                        {item.label}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
        </Page>
    );
}

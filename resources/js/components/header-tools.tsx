import { router } from '@inertiajs/react';
import {
    APPEARANCE_COMMAND,
    AppearanceButton,
    ColorSchemeToggle,
    CommandPaletteButton,
    ContrastToggle,
    useColorScheme,
    useContrast,
    ViewAlignToggle,
} from '@eduksx/ui';
import type { CommandItem, NavGroup, ViewWidth } from '@eduksx/ui';
import { useMemo } from 'react';
import ViewWidthTabs from '@/components/view-width-tabs';

/** Werkzeuge rechts oben: Suche (Ctrl/⌘ K), Ansicht, Farbschema, Kontrast, Erscheinungsbild. Alles nur im Browser. */
export default function HeaderTools({
    groups,
    view,
    onViewChange,
}: {
    groups: NavGroup[];
    view: ViewWidth;
    onViewChange: (view: ViewWidth) => void;
}) {
    const [scheme, setScheme] = useColorScheme();
    const [contrast, setContrast] = useContrast();
    const items = useMemo<CommandItem[]>(() => {
        const pages = groups.flatMap((group) =>
            (group.items ?? []).map((item) => ({
                label: item.label,
                href: item.href ?? '/',
                hint: group.label,
            })),
        );
        pages.push({ label: 'Sitemap', href: '/sitemap', hint: 'Information' });

        return [
            ...pages.map((page, index) => ({
                id: `seite:${page.href}`,
                group: 'Seiten',
                label: page.label,
                hint: page.hint,
                suggested: index < 5,
                onSelect: () => router.visit(page.href),
            })),
            {
                id: 'farbschema:light',
                group: 'Einstellungen',
                label: 'Farbschema: Hell',
                keywords: 'hell light farbe modus',
                onSelect: () => setScheme('light'),
            },
            {
                id: 'farbschema:dark',
                group: 'Einstellungen',
                label: 'Farbschema: Dunkel',
                keywords: 'dunkel dark nacht farbe modus',
                onSelect: () => setScheme('dark'),
            },
            {
                id: 'farbschema:system',
                group: 'Einstellungen',
                label: 'Farbschema: Wie System',
                keywords: 'system automatisch farbe modus',
                onSelect: () => setScheme('system'),
            },
            {
                id: 'kontrast',
                group: 'Einstellungen',
                label: contrast
                    ? 'Kontrastmodus ausschalten'
                    : 'Kontrastmodus einschalten',
                keywords: 'kontrast hoher sehen barrierefrei',
                onSelect: () => setContrast(!contrast),
            },
            APPEARANCE_COMMAND,
        ];
    }, [groups, contrast, setScheme, setContrast]);

    return (
        <>
            <CommandPaletteButton items={items} />
            <ViewWidthTabs
                value={view}
                onChange={onViewChange}
                className="hidden sm:inline-flex"
            />
            <ViewAlignToggle sideNav className="hidden sm:inline-flex" />
            <ColorSchemeToggle value={scheme} onChange={setScheme} />
            <ContrastToggle value={contrast} onChange={setContrast} />
            <AppearanceButton />
        </>
    );
}

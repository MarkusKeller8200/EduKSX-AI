import type { NavGroup, NavLink } from '@eduksx/ui';
import {
    Activity,
    Ban,
    BookOpen,
    Bot,
    Boxes,
    AudioLines,
    Building2,
    CircleHelp,
    Gauge,
    Landmark,
    LockOpen,
    MessageSquareText,
    Plug,
    Scale,
    Server,
    ShieldCheck,
    Sparkles,
    UserCog,
    Users,
    UsersRound,
} from '@eduksx/ui/lucide';
import type { LucideIcon } from '@eduksx/ui/lucide';
import { createElement } from 'react';
import type { Can } from '@/types/shared';

const icon = (symbol: LucideIcon) =>
    createElement(symbol, { 'aria-hidden': true });

const link = (href: string, label: string, symbol: LucideIcon): NavLink => ({
    id: href,
    href,
    label,
    icon: icon(symbol),
});

/** Menü der Seitenleiste: nur Einträge, deren Seite die Person öffnen darf. */
export function navigation(can: Can | undefined): NavGroup[] {
    const groups: NavGroup[] = [];
    if (can) {
        groups.push({
            id: 'arbeiten',
            label: 'Arbeiten',
            icon: icon(Sparkles),
            color: 'var(--chart-1)',
            items: [
                ...(can['conversations.write']
                    ? [link('/', 'Chat', MessageSquareText)]
                    : []),
                link('/assistenten', 'Assistenten', Bot),
                link('/wissen', 'Wissen', BookOpen),
                ...(can['transcriptions.write']
                    ? [link('/transkription', 'Transkription', AudioLines)]
                    : []),
            ],
        });
    }
    if (can?.['administration.access']) {
        groups.push({
            id: 'verwaltung',
            label: 'Verwaltung',
            icon: icon(Server),
            color: 'var(--chart-2)',
            items: [
                link('/admin/systemzustand', 'Systemzustand', Activity),
                link('/admin/organisation', 'Organisation', Building2),
                link('/admin/benutzer', 'Benutzer', Users),
                link('/admin/gruppen', 'Gruppen', UsersRound),
                link('/admin/rollen', 'Rollen und Rechte', UserCog),
                link('/admin/modelle', 'Modelle', Boxes),
                link('/admin/nutzungslimit', 'Nutzungslimit', Gauge),
                link('/admin/betriebsorte', 'Betriebsorte', Server),
                link('/admin/werkzeuge', 'Werkzeuge', Plug),
                link('/admin/datenschutz', 'Datenschutzregeln', ShieldCheck),
            ],
        });
    }
    if (can?.['accounts.restrict_processing']) {
        groups.push({
            id: 'datenschutzstelle',
            label: 'Datenschutzstelle',
            short: 'Datenschutz',
            icon: icon(ShieldCheck),
            color: 'var(--chart-4)',
            items: [link('/einschraenkungen', 'Eingeschränkte Konten', Ban)],
        });
    }
    if (can?.['accounts.confirm_lift']) {
        groups.push({
            id: 'schulpraesidium',
            label: 'Schulpräsidium',
            short: 'Präsidium',
            icon: icon(Landmark),
            color: 'var(--chart-4)',
            items: [link('/aufhebungen', 'Aufhebungen', LockOpen)],
        });
    }
    groups.push({
        id: 'information',
        label: 'Information',
        icon: icon(CircleHelp),
        color: 'var(--chart-3)',
        items: [
            link('/hilfe', 'Hilfe', CircleHelp),
            link('/ki-hinweise', 'KI-Hinweise', Sparkles),
            link('/datenschutz', 'Datenschutz', ShieldCheck),
            link('/rechtliches', 'Rechtliches', Scale),
        ],
    });

    return groups;
}

/** Eintrag zur Adresse: genau gleich oder der längste Anfang; «/chat/…» gehört zu «Chat». */
export function currentLink(
    groups: NavGroup[],
    path: string,
): { group: NavGroup; link: NavLink } | null {
    const target = path.startsWith('/chat/') ? '/' : path;
    let best: { group: NavGroup; link: NavLink } | null = null;
    for (const group of groups) {
        for (const item of group.items ?? []) {
            const href = item.href ?? '';
            const matches =
                href === target ||
                (href !== '/' && target.startsWith(`${href}/`));
            if (
                matches &&
                href.length > (best?.link.href?.length ?? 0) - (best ? 0 : 1)
            ) {
                best = { group, link: item };
            }
        }
    }

    return best;
}

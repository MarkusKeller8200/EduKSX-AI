import { router, usePage } from '@inertiajs/react';
import {
    Alert,
    BrandWordmark,
    Breadcrumbs,
    Button,
    cn,
    ModuleSwitcher,
    SidebarLayout,
    SideNav,
    SideNavHeader,
    SideNavUser,
    SideNavVersion,
    useSidebar,
    useViewAlign,
    useViewWidth,
    viewAlignClass,
} from '@eduksx/ui';
import { useMemo } from 'react';
import type { ReactNode } from 'react';
import Footer from '@/components/footer';
import HeaderTools from '@/components/header-tools';
import InertiaLinks from '@/components/inertia-links';
import { usePageTitle } from '@/hooks/use-page-title';
import { stageLabel } from '@/lib/app-stage';
import { FOCUS_RING } from '@/lib/focus';
import { count } from '@/lib/labels';
import { currentLink, navigation } from '@/lib/nav';
import { pageWidthClass } from '@/lib/page-width';
import type { SharedProps } from '@/types/shared';

/** Rahmen aller Seiten mit Seitenleiste; ohne Anmeldung nur mit den öffentlichen Seiten. */
export default function AppLayout({ children }: { children: ReactNode }) {
    const page = usePage<SharedProps>();
    const {
        auth,
        demo,
        flash,
        footer,
        modules,
        organization,
        restrictionNotice,
    } = page.props;
    const [view, setView] = useViewWidth();
    const [align] = useViewAlign();
    const groups = useMemo(() => navigation(auth?.can), [auth?.can]);
    const path = page.url.split(/[?#]/)[0];
    const current = currentLink(groups, path);

    return (
        <>
            <a
                href="#inhalt"
                className={cn(
                    'sr-only bg-background text-sm focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-(--layer-dialog) focus:px-3 focus:py-2 focus:shadow-md',
                    FOCUS_RING,
                )}
            >
                Zum Inhalt springen
            </a>
            <SidebarLayout
                sheetTitle="Menü"
                header={
                    <InertiaLinks>
                        <SideNavHeader
                            brand={
                                <BrandWordmark brand="education" suffix="AI" />
                            }
                            module="ai"
                            organization={organization ?? undefined}
                            homeHref={auth ? '/' : '/hilfe'}
                        />
                    </InertiaLinks>
                }
                nav={
                    <InertiaLinks>
                        <SideNav
                            groups={groups}
                            current={current?.link.id}
                            variant="flaeche"
                            storageKey="ai"
                        />
                    </InertiaLinks>
                }
                footer={
                    <>
                        <SideNavVersion
                            version={footer.version}
                            build={footer.build}
                            stage={stageLabel(footer.stage)}
                            href="/versionen"
                        />
                        <SideNavUser
                            name={auth?.user.name ?? 'Nicht angemeldet'}
                            detail={auth?.user.role}
                            items={
                                auth
                                    ? auth.can['models.choose']
                                        ? [myModels, ...accountItems]
                                        : accountItems
                                    : guestItems
                            }
                        />
                    </>
                }
                topbar={
                    <header className="flex min-h-9 items-center justify-between gap-2">
                        <InertiaLinks className="min-w-0 max-sm:overflow-hidden">
                            <Trail
                                group={current?.group.label ?? 'EduKSX-AI'}
                                link={current?.link}
                                exact={current?.link.href === path}
                            />
                        </InertiaLinks>
                        <div className="flex shrink-0 items-center gap-2">
                            <HeaderTools
                                groups={groups}
                                view={view}
                                onViewChange={setView}
                            />
                            {/* zuletzt: Die Liste öffnet nach links und hat so auch auf dem Handy Platz */}
                            <ModuleSwitcher modules={modules} current="ai" />
                        </div>
                    </header>
                }
            >
                <div className="flex min-h-[calc(100dvh-3.25rem)] flex-col">
                    <main
                        id="inhalt"
                        tabIndex={-1}
                        className={cn(
                            'flex w-full flex-1 flex-col gap-6 p-4 outline-none sm:p-6',
                            viewAlignClass(align, true),
                            pageWidthClass(view, page.component),
                        )}
                    >
                        {demo && page.component === 'chat' ? (
                            <Alert variant="info" title="Vorführung">
                                Alle Personen und Dokumente sind erfunden, die
                                Antworten sind simuliert. Bitte keine echten
                                Daten eingeben.
                            </Alert>
                        ) : null}
                        {restrictionNotice && page.component === 'chat' ? (
                            <RestrictionNotice {...restrictionNotice} />
                        ) : null}
                        {flash.status ? (
                            <Alert variant="success" announce>
                                {flash.status}
                            </Alert>
                        ) : null}
                        {flash.error ? (
                            <Alert variant="destructive" announce>
                                {flash.error}
                            </Alert>
                        ) : null}
                        {children}
                    </main>
                    <Footer />
                </div>
            </SidebarLayout>
        </>
    );
}

/** Fällige Überprüfungen und offene Anträge (#29): nur Zahlen, nie ein Name. */
function RestrictionNotice({
    reviews,
    requests,
    href,
}: NonNullable<SharedProps['restrictionNotice']>) {
    const parts = [
        reviews > 0
            ? `${count(reviews, 'Überprüfung ist', 'Überprüfungen sind')} fällig.`
            : null,
        requests > 0
            ? `${count(requests, 'Antrag wartet', 'Anträge warten')} auf Ihre Bestätigung.`
            : null,
    ];

    return (
        <Alert
            variant="warning"
            title="Eingeschränkte Konten"
            action={
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => router.visit(href)}
                >
                    Ansehen
                </Button>
            }
        >
            {parts.filter(Boolean).join(' ')}
        </Alert>
    );
}

const visit = (id: string, label: string, href: string) => ({
    id,
    label,
    onSelect: () => router.visit(href),
});
const guestItems = [
    visit('anmelden', 'Anmelden', '/anmelden'),
    visit('sitemap', 'Sitemap', '/sitemap'),
];
const myModels = visit('modelle', 'Meine Modelle', '/konto/modelle');
const accountItems = [
    visit('daten', 'Meine Daten', '/konto/daten'),
    visit('rechte', 'Meine Rollen und Rechte', '/konto/rechte'),
    visit('sicherheit', 'Konto und Sicherheit', '/konto/sicherheit'),
    visit('hilfe', 'Hilfe', '/hilfe'),
    visit('sitemap', 'Sitemap', '/sitemap'),
    {
        id: 'abmelden',
        label: 'Abmelden',
        separatorBefore: true,
        onSelect: () => router.post('/abmelden'),
    },
];

function Trail({
    group,
    link,
    exact,
}: {
    group: string;
    link?: { label: string; href?: string };
    exact: boolean;
}) {
    const sidebar = useSidebar();
    const title = usePageTitle();
    const items: { label: string; href?: string }[] = [
        { label: group },
        ...(link ? [{ label: link.label, href: link.href }] : []),
    ];
    if (!exact && title && title !== link?.label) {
        items.push({ label: title });
    }
    const openMenu = (): void => {
        if (sidebar?.sheet) {
            sidebar.setOpenSheet(true);
        } else {
            sidebar?.setCollapsed(false);
        }
    };

    return (
        <Breadcrumbs
            items={
                sidebar?.mobile && items.length > 1 ? items.slice(-1) : items
            }
            onMenu={openMenu}
        />
    );
}

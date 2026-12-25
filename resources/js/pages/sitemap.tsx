import { Link, usePage } from '@inertiajs/react';
import { Sitemap as SitemapList } from '@eduksx/ui';
import { useMemo } from 'react';
import Page from '@/components/page';
import { sitemap } from '@/lib/sitemap';
import type { SharedProps } from '@/types/shared';

/** Alle Seiten nach dem Menü, nur was die Person öffnen darf; dazu die Seiten ohne eigenen Menüpunkt. */
export default function Sitemap() {
    const { auth } = usePage<SharedProps>().props;
    const sections = useMemo(() => sitemap(auth?.can), [auth?.can]);

    return (
        <Page title="Sitemap" description="Alle Seiten, die Sie öffnen können">
            <SitemapList sections={sections} linkComponent={Link} />
        </Page>
    );
}

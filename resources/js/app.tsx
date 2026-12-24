import { createInertiaApp } from '@inertiajs/react';
import {
    COLOR_SCHEMES,
    COLOR_SCHEME_STORAGE_KEY,
    NewVersionNotice,
    resolveDark,
} from '@eduksx/ui';
import type { ColorScheme } from '@eduksx/ui';
import type { ReactNode } from 'react';
import { createRoot } from 'react-dom/client';
import AppLayout from '@/layouts/app-layout';

const appName = 'EduKSX-AI';
type PageModule = {
    default: ((props: never) => ReactNode) & {
        layout?: (page: ReactNode) => ReactNode;
    };
};
const pages = import.meta.glob<PageModule>('./pages/**/*.tsx');

void createInertiaApp({
    resolve: async (name: string) => {
        const loader = pages[`./pages/${name}.tsx`];
        if (!loader) {
            throw new Error(`Page not found: ${name}`);
        }
        const page = (await loader()).default;
        // Rahmen bleibt beim Seitenwechsel stehen; Anmeldeseiten bringen ihren eigenen mit
        if (!name.startsWith('auth/')) {
            page.layout ??= (content) => <AppLayout>{content}</AppLayout>;
        }

        return page as never;
    },
    title: (title) => (title ? `${title} – ${appName}` : appName),
    strictMode: true,
});

/** «Wie System» folgt dem Betriebssystem auch auf Seiten ohne Umschalter. */
window
    .matchMedia('(prefers-color-scheme: dark)')
    .addEventListener('change', () => {
        let scheme: ColorScheme = 'system';
        try {
            const stored = window.localStorage.getItem(
                COLOR_SCHEME_STORAGE_KEY,
            ) as ColorScheme;
            scheme = COLOR_SCHEMES.includes(stored) ? stored : 'system';
        } catch {
            // gesperrter Speicher: «Wie System»
        }
        const dark = resolveDark(scheme);
        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
    });

// Hinweis «Neue Version verfügbar»: eigener React-Baum, damit Seitenwechsel ihn nicht neu aufbauen
const notice = document.getElementById('neue-version');
const version = document.querySelector<HTMLMetaElement>(
    'meta[name="app-version"]',
);
if (notice && version?.content) {
    createRoot(notice).render(
        <NewVersionNotice
            current={{
                version: version.content,
                stage: version.dataset.stage || undefined,
                build: version.dataset.build || undefined,
            }}
            url="/version.json"
            enabled={!import.meta.env.DEV}
        />,
    );
}

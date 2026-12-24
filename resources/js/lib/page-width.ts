import { viewWidthClass } from '@eduksx/ui';
import type { ViewWidth } from '@eduksx/ui';

/** Breite des Inhalts: Fliesstext höchstens «Breit», Anmeldung immer schmal, Arbeitsseiten bis «Voll». */
export function pageWidthClass(view: ViewWidth, component: string): string {
    if (component.startsWith('auth/')) {
        return viewWidthClass(view, true);
    }

    return viewWidthClass(
        component.startsWith('info/') && view === 'full' ? 'wide' : view,
    );
}

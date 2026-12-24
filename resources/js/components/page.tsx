import { Head, Link } from '@inertiajs/react';
import { buttonClasses, PageHeader } from '@eduksx/ui';
import type { ButtonVariant } from '@eduksx/ui';
import type { ReactNode } from 'react';

/** Kopf jeder Seite: Titel im Browser, eine Überschrift, höchstens eine Hauptaktion. */
export default function Page({
    title,
    description,
    actions,
    children,
}: {
    title: string;
    description?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
}) {
    return (
        <>
            <Head title={title} />
            <PageHeader
                title={title}
                description={description}
                actions={actions}
            />
            {children}
        </>
    );
}

/** Link im Aussehen eines Knopfs. */
export function LinkButton({
    href,
    variant = 'default',
    size,
    icon,
    children,
}: {
    href: string;
    variant?: ButtonVariant;
    size?: 'sm' | 'default';
    icon?: ReactNode;
    children: ReactNode;
}) {
    return (
        <Link href={href} className={buttonClasses({ variant, size })}>
            {icon}
            {children}
        </Link>
    );
}

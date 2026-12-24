import { Badge } from '@eduksx/ui';
import type { BadgeVariant } from '@eduksx/ui';
import {
    Building2,
    CircleCheck,
    CircleX,
    Clock,
    Globe,
    Lock,
    ShieldAlert,
    Users,
} from '@eduksx/ui/lucide';
import type { LucideIcon } from '@eduksx/ui/lucide';
import type { ReactNode } from 'react';
import { LEVEL_LABEL, SCOPE_LABEL } from '@/lib/labels';
import type { Level, Scope } from '@/types/shared';

/** Zustand immer mit Symbol und Text, nie nur mit Farbe. */
export function StatusBadge({
    icon: Icon,
    variant = 'outline',
    children,
}: {
    icon: LucideIcon;
    variant?: BadgeVariant;
    children: ReactNode;
}) {
    return (
        <Badge variant={variant}>
            <Icon aria-hidden className="size-3" />
            {children}
        </Badge>
    );
}

const LEVEL_STYLE: Record<Level, [LucideIcon, BadgeVariant]> = {
    public: [Globe, 'outline'],
    internal: [Building2, 'secondary'],
    confidential: [Lock, 'warning'],
    sensitive: [ShieldAlert, 'destructive'],
};

export function LevelBadge({ level }: { level: Level }) {
    const [icon, variant] = LEVEL_STYLE[level];

    return (
        <StatusBadge icon={icon} variant={variant}>
            {LEVEL_LABEL[level]}
        </StatusBadge>
    );
}

const SCOPE_ICON: Record<Scope, LucideIcon> = {
    private: Lock,
    groups: Users,
    organization: Building2,
};

export function ScopeBadge({ scope }: { scope: Scope }) {
    return (
        <StatusBadge icon={SCOPE_ICON[scope]}>{SCOPE_LABEL[scope]}</StatusBadge>
    );
}

export function OnOffBadge({
    on,
    labels = ['Aktiv', 'Ausgeschaltet'],
}: {
    on: boolean;
    labels?: [string, string];
}) {
    return (
        <StatusBadge
            icon={on ? CircleCheck : CircleX}
            variant={on ? 'success' : 'outline'}
        >
            {on ? labels[0] : labels[1]}
        </StatusBadge>
    );
}

export function ReachableBadge({ ok }: { ok: boolean | null | undefined }) {
    if (ok === null || ok === undefined) {
        return <StatusBadge icon={Clock}>Noch nicht geprüft</StatusBadge>;
    }

    return (
        <StatusBadge
            icon={ok ? CircleCheck : CircleX}
            variant={ok ? 'success' : 'destructive'}
        >
            {ok ? 'Erreichbar' : 'Nicht erreichbar'}
        </StatusBadge>
    );
}

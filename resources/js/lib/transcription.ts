import { CircleCheck, CircleX, Clock } from '@eduksx/ui/lucide';
import type { Level } from '@/types/shared';

export type TranscriptionStatus =
    | 'pending'
    | 'running'
    | 'done'
    | 'failed'
    | 'expired';

export type TranscriptionSummary = {
    id: string;
    title: string;
    recording_kind: 'dictation' | 'meeting';
    protection_level: Level;
    status: TranscriptionStatus;
    size_bytes: number;
    created_at: string;
};

export const KIND = { dictation: 'Diktat', meeting: 'Sitzung' } as const;

export const STATUS = {
    pending: [Clock, 'outline', 'Wartet'],
    running: [Clock, 'info', 'Wird umgewandelt'],
    done: [CircleCheck, 'success', 'Text bereit'],
    failed: [CircleX, 'destructive', 'Fehlgeschlagen'],
    expired: [Clock, 'outline', 'Text gelöscht'],
} as const;

export const isRunning = (status: TranscriptionStatus): boolean =>
    status === 'pending' || status === 'running';

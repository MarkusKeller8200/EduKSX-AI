import type { Chat } from '@/chat/use-chat';
import type { ChatProps, ModelPurpose } from '@/chat/types';
import type { Level, ModelChoice } from '@/types/shared';

export type Choice = { modelId: string | null; purpose: ModelPurpose | null };

/** Sind Bilder im Spiel, sucht «Auto» ein Modell mit Bildverständnis (gleiche Regel wie auf dem Server). */
export const usesImages = (chat: Chat, props: ChatProps): boolean =>
    [
        ...chat.files,
        ...chat.messages.flatMap((entry) => entry.attachments),
    ].some((file) => props.limits.images.includes(file.mime_type));

/** Modell für eine Wahl: das gewählte, sonst nach Zweck, sonst jenes des Assistenten, sonst «Auto». */
export function modelFor(
    props: ChatProps,
    level: Level,
    { modelId, purpose }: Choice,
    images: boolean,
): ModelChoice | undefined {
    const id =
        modelId ??
        (purpose ? null : props.assistant?.model_id) ??
        props.picks[purpose ?? 'auto'][level][images ? 'images' : 'text'];

    return props.models.find((model) => model.id === id);
}

/** Dasselbe, aber nur, wenn das Modell bei dieser Stufe antworten darf. */
export function activeModel(
    ...args: Parameters<typeof modelFor>
): ModelChoice | undefined {
    const model = modelFor(...args);

    return model?.levels[args[1]].allowed ? model : undefined;
}

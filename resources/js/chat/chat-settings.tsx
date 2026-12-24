import {
    Button,
    Dialog,
    MultiSelect,
    ProcessingBadge,
    Switch,
} from '@eduksx/ui';
import { BookOpen, Paperclip } from '@eduksx/ui/lucide';
import { useRef, useState } from 'react';
import type { ChatProps } from '@/chat/types';
import type { Chat } from '@/chat/use-chat';
import { SelectField } from '@/components/form';
import { LEVEL_LABEL, LEVELS, levelAllows } from '@/lib/labels';
import type { Can, Level, ModelChoice } from '@/types/shared';

export const ACCEPT = '.pdf,.docx,.xlsx,.txt,.md,.csv,.png,.jpg,.jpeg,.webp';

/** Welches Modell antwortet bei dieser Stufe, und wo wird gerechnet? */
export function activeModel(
    props: ChatProps,
    level: Level,
    modelId: string | null,
): ModelChoice | undefined {
    const find = (id: string | null) =>
        props.models.find((model) => model.id === id);
    const chosen = find(modelId);

    return chosen?.levels[level].allowed
        ? chosen
        : find(props.defaultModels[level]);
}

export default function ChatSettings({
    chat,
    props,
    can,
}: {
    chat: Chat;
    props: ChatProps;
    can: Can;
}) {
    const { level, modelId, collectionIds, webSearch } = chat.settings;
    const [knowledge, setKnowledge] = useState(false);
    const [selection, setSelection] = useState(collectionIds);
    const input = useRef<HTMLInputElement>(null);
    const model = activeModel(props, level, modelId);
    const route = model?.levels[level];
    const minimum = chat.messages.length > 0 ? level : 'public';
    const full =
        chat.files.length + chat.uploading.length >= props.limits.attachments;

    return (
        <div className="flex flex-col gap-3">
            <div className="flex flex-wrap items-end gap-3">
                <div className="min-w-44">
                    <SelectField
                        id="protection_level"
                        label="Schutzstufe"
                        value={level}
                        disabled={chat.busy}
                        onChange={(next) =>
                            void chat.change({
                                level: next as Level,
                                ...(next !== 'public'
                                    ? { webSearch: false }
                                    : {}),
                            })
                        }
                        options={LEVELS.map((value) => ({
                            value,
                            label: LEVEL_LABEL[value],
                            disabled:
                                !levelAllows(value, minimum) ||
                                (!can['confidential_data.process'] &&
                                    levelAllows(value, 'confidential')),
                        }))}
                    />
                </div>
                {can['models.choose'] && props.models.length > 0 ? (
                    <div className="min-w-52 flex-1">
                        <SelectField
                            id="model_id"
                            label="Modell"
                            value={
                                chat.settings.modelId &&
                                model?.id === chat.settings.modelId
                                    ? chat.settings.modelId
                                    : ''
                            }
                            disabled={chat.busy}
                            onChange={(next) =>
                                void chat.change({ modelId: next || null })
                            }
                            empty={`Standard${model ? ` (${props.models.find((m) => m.id === props.defaultModels[level])?.name ?? 'keines'})` : ''}`}
                            options={props.models.map((choice) => ({
                                value: choice.id,
                                label: choice.levels[level].allowed
                                    ? choice.name
                                    : `${choice.name}: ${choice.levels[level].reason}`,
                                disabled: !choice.levels[level].allowed,
                            }))}
                        />
                    </div>
                ) : null}
                {can['attachments.write'] ? (
                    <>
                        <Button
                            variant="outline"
                            icon={<Paperclip />}
                            disabled={full || chat.busy}
                            onClick={() => input.current?.click()}
                        >
                            Datei anhängen
                        </Button>
                        <input
                            ref={input}
                            type="file"
                            multiple
                            hidden
                            accept={ACCEPT}
                            onChange={(event) => {
                                const room =
                                    props.limits.attachments -
                                    chat.files.length;
                                void chat.upload(
                                    [...(event.target.files ?? [])].slice(
                                        0,
                                        room,
                                    ),
                                );
                                event.target.value = '';
                            }}
                        />
                    </>
                ) : null}
                {props.collections.length > 0 ? (
                    <Button
                        variant="outline"
                        icon={<BookOpen />}
                        disabled={chat.busy}
                        onClick={() => {
                            setSelection(collectionIds);
                            setKnowledge(true);
                        }}
                    >
                        Wissen
                        {collectionIds.length > 0
                            ? ` (${collectionIds.length})`
                            : ''}
                    </Button>
                ) : null}
                {props.webSearch && level === 'public' ? (
                    <Switch
                        checked={webSearch}
                        onCheckedChange={(next) =>
                            void chat.change({ webSearch: next })
                        }
                        label="Websuche"
                        disabled={chat.busy}
                    />
                ) : null}
            </div>
            {route?.place ? (
                <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                    <span>Verarbeitung:</span>
                    <ProcessingBadge
                        location={route.place}
                        provider={route.endpoint}
                    />
                </div>
            ) : null}
            <Dialog
                open={knowledge}
                onOpenChange={setKnowledge}
                title="Wissen verwenden"
                description="Die Antworten stützen sich zusätzlich auf diese Sammlungen und nennen die Quellen."
                footer={
                    <Button
                        onClick={async () => {
                            if (
                                await chat.change({ collectionIds: selection })
                            ) {
                                setKnowledge(false);
                            }
                        }}
                    >
                        Übernehmen
                    </Button>
                }
            >
                <MultiSelect
                    label="Sammlungen"
                    placeholder="Sammlung suchen"
                    options={props.collections.map((collection) => ({
                        value: collection.id,
                        label: collection.name,
                        hint: levelAllows(level, collection.protection_level)
                            ? LEVEL_LABEL[collection.protection_level]
                            : `braucht die Schutzstufe ${LEVEL_LABEL[collection.protection_level]}`,
                        disabled: !levelAllows(
                            level,
                            collection.protection_level,
                        ),
                    }))}
                    value={selection}
                    onChange={setSelection}
                />
            </Dialog>
        </div>
    );
}

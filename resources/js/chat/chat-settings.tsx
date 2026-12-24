import { Link } from '@inertiajs/react';
import {
    Button,
    Dialog,
    MultiSelect,
    ProcessingBadge,
    Switch,
} from '@eduksx/ui';
import { BookOpen, Paperclip } from '@eduksx/ui/lucide';
import { useRef, useState } from 'react';
import { activeModel, modelFor, usesImages } from '@/chat/model-choice';
import type { ChatProps, ModelPurpose } from '@/chat/types';
import type { Chat } from '@/chat/use-chat';
import { SelectField } from '@/components/form';
import { LEVEL_LABEL, LEVELS, levelAllows } from '@/lib/labels';
import type { Can, Level } from '@/types/shared';

export const ACCEPT = '.pdf,.docx,.xlsx,.txt,.md,.csv,.png,.jpg,.jpeg,.webp';

export default function ChatSettings({
    chat,
    props,
    can,
}: {
    chat: Chat;
    props: ChatProps;
    can: Can;
}) {
    const { level, modelId, purpose, collectionIds, webSearch } = chat.settings;
    const [knowledge, setKnowledge] = useState(false);
    const [selection, setSelection] = useState(collectionIds);
    const input = useRef<HTMLInputElement>(null);
    const images = usesImages(chat, props);
    const model = activeModel(props, level, { modelId, purpose }, images);
    const route = model?.levels[level];
    const minimum =
        chat.messages.length > 0 || chat.conversation?.transcription
            ? level
            : 'public';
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
                        <ModelField chat={chat} props={props} images={images} />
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
            <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                {route?.place ? (
                    <>
                        <span>Verarbeitung:</span>
                        <ProcessingBadge
                            location={route.place}
                            provider={route.endpoint}
                        />
                    </>
                ) : null}
                {can['models.choose'] && props.models.length > 0 ? (
                    <Link
                        href="/konto/modelle"
                        className="ml-auto underline underline-offset-4"
                    >
                        Meine Modelle
                    </Link>
                ) : null}
            </div>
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

const PURPOSE = 'zweck:';

/** «Auto», ein Zweck oder ein bestimmtes Modell; eigene Favoriten stehen vor den übrigen Modellen. */
function ModelField({
    chat,
    props,
    images,
}: {
    chat: Chat;
    props: ChatProps;
    images: boolean;
}) {
    const { level, modelId, purpose } = chat.settings;
    const auto = modelFor(
        props,
        level,
        { modelId: null, purpose: null },
        images,
    );
    const known = props.models.some((model) => model.id === modelId);
    const entry = (model: (typeof props.models)[number]) => ({
        value: model.id,
        label: model.levels[level].allowed
            ? model.name
            : `${model.name}: ${model.levels[level].reason}`,
        disabled: !model.levels[level].allowed,
    });
    const purposes = (
        Object.entries(props.purposes) as [ModelPurpose, string][]
    ).filter(
        ([key]) =>
            key === purpose ||
            props.models.some((model) => model.capabilities.includes(key)),
    );

    return (
        <SelectField
            id="model_id"
            label="Modell"
            value={modelId ? modelId : purpose ? `${PURPOSE}${purpose}` : ''}
            disabled={chat.busy}
            onChange={(next) =>
                void chat.change(
                    next.startsWith(PURPOSE)
                        ? {
                              modelId: null,
                              purpose: next.slice(
                                  PURPOSE.length,
                              ) as ModelPurpose,
                          }
                        : { modelId: next || null, purpose: null },
                )
            }
            empty={auto ? `Auto (${auto.name})` : 'Auto'}
            options={
                modelId && !known
                    ? [
                          {
                              value: modelId,
                              label: 'Früheres Modell: nicht mehr verfügbar',
                              disabled: true,
                          },
                      ]
                    : []
            }
            groups={[
                {
                    label: 'Nach Zweck',
                    options: purposes.map(([key, label]) => {
                        const model = activeModel(
                            props,
                            level,
                            { modelId: null, purpose: key },
                            images,
                        );

                        return {
                            value: `${PURPOSE}${key}`,
                            label: model
                                ? `${label} (${model.name})`
                                : `${label}: kein Modell für diese Schutzstufe`,
                            disabled: !model,
                        };
                    }),
                },
                {
                    label: 'Favoriten',
                    options: props.models
                        .filter((model) => model.is_favorite)
                        .map(entry),
                },
                {
                    label: props.models.some((model) => model.is_favorite)
                        ? 'Weitere Modelle'
                        : 'Modelle',
                    options: props.models
                        .filter((model) => !model.is_favorite)
                        .map(entry),
                },
            ].filter((group) => group.options.length > 0)}
        />
    );
}

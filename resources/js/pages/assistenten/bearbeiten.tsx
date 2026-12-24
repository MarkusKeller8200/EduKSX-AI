import { router, useForm } from '@inertiajs/react';
import {
    Card,
    CardContent,
    DeleteButton,
    FieldGroup,
    MultiSelect,
    Switch,
} from '@eduksx/ui';
import {
    EditForm,
    LevelField,
    SelectField,
    SharingFields,
    TextAreaField,
    TextField,
} from '@/components/form';
import Page from '@/components/page';
import { LEVEL_LABEL, levelAllows } from '@/lib/labels';
import type {
    CollectionOption,
    Level,
    ModelChoice,
    Option,
    Scope,
} from '@/types/shared';

type Assistant = {
    id: string;
    name: string;
    symbol: string | null;
    description: string | null;
    instructions: string | null;
    model_id: string | null;
    protection_level: Level;
    web_search: boolean;
    starters: string[];
    sharing_scope: Scope;
    collection_ids: string[];
    group_ids: string[];
    lock_version: number;
};

export default function EditAssistant({
    assistant,
    models,
    collections,
    groups,
    mayShare,
}: {
    assistant: Assistant | null;
    models: ModelChoice[];
    collections: CollectionOption[];
    groups: Option[];
    mayShare: boolean;
}) {
    const form = useForm({
        name: assistant?.name ?? '',
        symbol: assistant?.symbol ?? '',
        description: assistant?.description ?? '',
        instructions: assistant?.instructions ?? '',
        model_id: assistant?.model_id ?? '',
        protection_level: assistant?.protection_level ?? ('internal' as Level),
        web_search: assistant?.web_search ?? false,
        starters: (assistant?.starters ?? []).join('\n'),
        collection_ids: assistant?.collection_ids ?? [],
        sharing_scope: assistant?.sharing_scope ?? ('private' as Scope),
        group_ids: assistant?.group_ids ?? [],
        lock_version: assistant?.lock_version ?? 1,
    });
    const { data, setData, errors } = form;
    const level = data.protection_level;

    const submit = (): void => {
        form.transform((values) => ({
            ...values,
            model_id: values.model_id || null,
            starters: values.starters
                .split('\n')
                .map((line) => line.trim())
                .filter(Boolean),
        }));
        if (assistant) {
            form.put(`/assistenten/${assistant.id}`);
        } else {
            form.post('/assistenten');
        }
    };

    return (
        <Page
            title={assistant ? assistant.name : 'Neuer Assistent'}
            actions={
                assistant ? (
                    <DeleteButton
                        itemKind="Assistent"
                        itemName={assistant.name}
                        consequence="Unterhaltungen mit diesem Assistenten bleiben erhalten."
                        onDelete={() =>
                            router.delete(`/assistenten/${assistant.id}`)
                        }
                    />
                ) : null
            }
        >
            <EditForm
                form={form}
                onSubmit={submit}
                onCancel={() => router.visit('/assistenten')}
            >
                <Card>
                    <CardContent className="flex flex-col gap-8 pt-6">
                        <FieldGroup title="Angaben">
                            <TextField
                                id="name"
                                label="Name"
                                value={data.name}
                                onChange={(value) => setData('name', value)}
                                error={errors.name}
                                maxLength={100}
                                required
                            />
                            <TextField
                                id="symbol"
                                label="Symbol"
                                hint="Höchstens zwei Zeichen, zum Beispiel ein Emoji"
                                value={data.symbol}
                                onChange={(value) => setData('symbol', value)}
                                error={errors.symbol}
                            />
                            <TextField
                                id="description"
                                label="Beschreibung"
                                value={data.description}
                                onChange={(value) =>
                                    setData('description', value)
                                }
                                error={errors.description}
                                maxLength={300}
                            />
                        </FieldGroup>
                        <FieldGroup
                            title="Verhalten"
                            description="Diese Anweisungen stehen vor jeder Unterhaltung. Bitte ohne Personendaten."
                        >
                            <TextAreaField
                                id="instructions"
                                label="Anweisungen"
                                rows={8}
                                maxLength={4000}
                                hint="Aufgabe, Ton und Grenzen: «Du schreibst Briefe an Eltern, sachlich und kurz.»"
                                value={data.instructions}
                                onChange={(value) =>
                                    setData('instructions', value)
                                }
                                error={errors.instructions}
                            />
                            <TextAreaField
                                id="starters"
                                label="Vorschläge zum Einstieg"
                                hint="Eine Frage je Zeile, höchstens sechs"
                                value={data.starters}
                                onChange={(value) => setData('starters', value)}
                                error={
                                    errors.starters ??
                                    (errors as Record<string, string>)[
                                        'starters.0'
                                    ]
                                }
                            />
                        </FieldGroup>
                        <FieldGroup title="Verarbeitung">
                            <LevelField
                                value={level}
                                onChange={(value) =>
                                    setData((all) => ({
                                        ...all,
                                        protection_level: value,
                                        web_search:
                                            value === 'public' &&
                                            all.web_search,
                                    }))
                                }
                                error={errors.protection_level}
                                hint="Unterhaltungen mit diesem Assistenten haben mindestens diese Stufe."
                            />
                            <SelectField
                                id="model_id"
                                label="Modell"
                                value={data.model_id}
                                onChange={(value) => setData('model_id', value)}
                                error={errors.model_id}
                                empty="Standardmodell der Schutzstufe"
                                options={models.map((model) => ({
                                    value: model.id,
                                    label: model.levels[level].allowed
                                        ? model.name
                                        : `${model.name}: ${model.levels[level].reason}`,
                                    disabled: !model.levels[level].allowed,
                                }))}
                            />
                            {collections.length > 0 ? (
                                <div
                                    id="collection_ids"
                                    className="flex flex-col gap-2"
                                >
                                    <MultiSelect
                                        label="Wissen"
                                        placeholder="Sammlung suchen"
                                        options={collections.map((item) => ({
                                            value: item.id,
                                            label: item.name,
                                            hint: LEVEL_LABEL[
                                                item.protection_level
                                            ],
                                            disabled: !levelAllows(
                                                level,
                                                item.protection_level,
                                            ),
                                        }))}
                                        value={data.collection_ids}
                                        onChange={(value) =>
                                            setData('collection_ids', value)
                                        }
                                    />
                                    {errors.collection_ids ? (
                                        <p className="text-sm text-destructive">
                                            {errors.collection_ids}
                                        </p>
                                    ) : null}
                                </div>
                            ) : null}
                            <Switch
                                id="web_search"
                                checked={data.web_search}
                                onCheckedChange={(value) =>
                                    setData('web_search', value)
                                }
                                label="Websuche"
                                hint="Nur bei «Öffentlich», weil Suchanfragen die Schule verlassen"
                                disabled={level !== 'public'}
                            />
                        </FieldGroup>
                        <FieldGroup title="Freigabe">
                            <SharingFields
                                scope={data.sharing_scope}
                                groupIds={data.group_ids}
                                groups={groups}
                                mayShare={mayShare}
                                onScope={(value) =>
                                    setData('sharing_scope', value)
                                }
                                onGroups={(value) =>
                                    setData('group_ids', value)
                                }
                                errors={errors}
                            />
                        </FieldGroup>
                    </CardContent>
                </Card>
            </EditForm>
        </Page>
    );
}

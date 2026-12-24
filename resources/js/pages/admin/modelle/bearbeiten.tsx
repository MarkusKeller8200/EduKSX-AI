import { router, useForm } from '@inertiajs/react';
import {
    Card,
    CardContent,
    Checkbox,
    DeleteButton,
    FieldGroup,
    Input,
    RadioGroup,
} from '@eduksx/ui';
import {
    EditForm,
    PickMany,
    SelectField,
    TextAreaField,
    TextField,
    toOptions,
} from '@/components/form';
import Page from '@/components/page';
import { CAPABILITY_LABEL, PURPOSE_OPTIONS } from '@/lib/labels';
import type { Option } from '@/types/shared';

type Access = 'organization' | 'groups';
type Deployment = {
    endpoint_id: string;
    remote_model_name: string | null;
    priority: number;
};
type Model = {
    id: string;
    name: string;
    model_identifier: string;
    origin: string | null;
    license: string | null;
    parameter_size: string | null;
    context_tokens: number | null;
    model_card_url: string | null;
    purpose: string;
    description: string | null;
    lock_version: number;
    access_scope: Access;
    group_ids: string[];
    capabilities: string[];
    deployments: Deployment[];
};

export default function EditModel({
    model,
    groups,
    endpoints,
}: {
    model: Model | null;
    groups: Option[];
    endpoints: {
        id: string;
        name: string;
        internal: boolean;
        active: boolean;
    }[];
}) {
    const form = useForm({
        name: model?.name ?? '',
        model_identifier: model?.model_identifier ?? '',
        origin: model?.origin ?? '',
        license: model?.license ?? '',
        parameter_size: model?.parameter_size ?? '',
        context_tokens: model?.context_tokens?.toString() ?? '',
        model_card_url: model?.model_card_url ?? '',
        purpose: model?.purpose ?? 'chat',
        description: model?.description ?? '',
        capabilities: model?.capabilities ?? ['text'],
        deployments: model?.deployments ?? [],
        access_scope: model?.access_scope ?? ('organization' as Access),
        group_ids: model?.group_ids ?? [],
        lock_version: model?.lock_version ?? 1,
    });
    const { data, setData, errors } = form;
    const deployment = (id: string) =>
        data.deployments.find((row) => row.endpoint_id === id);
    const update = (id: string, patch: Partial<Deployment>): void =>
        setData(
            'deployments',
            data.deployments.map((row) =>
                row.endpoint_id === id ? { ...row, ...patch } : row,
            ),
        );

    return (
        <Page
            title={model ? model.name : 'Neues Modell'}
            actions={
                model ? (
                    <DeleteButton
                        size="default"
                        itemKind="Modell"
                        itemName={model.name}
                        consequence="Frühere Antworten behalten den Namen des Modells."
                        onDelete={() =>
                            router.delete(`/admin/modelle/${model.id}`)
                        }
                    />
                ) : null
            }
        >
            <EditForm
                form={form}
                onCancel={() => router.visit('/admin/modelle')}
                onSubmit={() => {
                    form.transform((values) => ({
                        ...values,
                        context_tokens: values.context_tokens
                            ? Number(values.context_tokens)
                            : null,
                    }));
                    if (model) {
                        form.put(`/admin/modelle/${model.id}`);
                    } else {
                        form.post('/admin/modelle');
                    }
                }}
            >
                <Card>
                    <CardContent className="flex flex-col gap-8 pt-6">
                        <FieldGroup title="Angaben aus der Modellkarte">
                            <TextField
                                id="name"
                                label="Name"
                                value={data.name}
                                onChange={(v) => setData('name', v)}
                                error={errors.name}
                                required
                            />
                            <TextField
                                id="model_identifier"
                                label="Kennung"
                                hint="Zum Beispiel swiss-ai/Apertus-v1.5-8B"
                                value={data.model_identifier}
                                onChange={(v) => setData('model_identifier', v)}
                                error={errors.model_identifier}
                                required
                            />
                            <SelectField
                                id="purpose"
                                label="Zweck"
                                value={data.purpose}
                                onChange={(v) => setData('purpose', v)}
                                error={errors.purpose}
                                options={PURPOSE_OPTIONS}
                                required
                            />
                            <TextField
                                id="origin"
                                label="Herkunft"
                                value={data.origin}
                                onChange={(v) => setData('origin', v)}
                                error={errors.origin}
                            />
                            <TextField
                                id="license"
                                label="Lizenz"
                                value={data.license}
                                onChange={(v) => setData('license', v)}
                                error={errors.license}
                            />
                            <TextField
                                id="parameter_size"
                                label="Grösse"
                                value={data.parameter_size}
                                onChange={(v) => setData('parameter_size', v)}
                                error={errors.parameter_size}
                            />
                            <TextField
                                id="context_tokens"
                                label="Kontext in Tokens"
                                inputMode="numeric"
                                value={data.context_tokens}
                                onChange={(v) => setData('context_tokens', v)}
                                error={errors.context_tokens}
                            />
                            <TextField
                                id="model_card_url"
                                label="Link zur Modellkarte"
                                type="url"
                                value={data.model_card_url}
                                onChange={(v) => setData('model_card_url', v)}
                                error={errors.model_card_url}
                            />
                            <TextAreaField
                                id="description"
                                label="Beschreibung"
                                value={data.description}
                                onChange={(v) => setData('description', v)}
                                error={errors.description}
                                maxLength={500}
                            />
                        </FieldGroup>
                        <fieldset className="flex flex-col gap-3">
                            <legend className="mb-2 font-semibold">
                                Fähigkeiten
                            </legend>
                            <div className="grid gap-2 sm:grid-cols-3">
                                {Object.entries(CAPABILITY_LABEL).map(
                                    ([key, label]) => (
                                        <Checkbox
                                            key={key}
                                            label={label}
                                            checked={data.capabilities.includes(
                                                key,
                                            )}
                                            onChange={(event) =>
                                                setData(
                                                    'capabilities',
                                                    event.target.checked
                                                        ? [
                                                              ...data.capabilities,
                                                              key,
                                                          ]
                                                        : data.capabilities.filter(
                                                              (item) =>
                                                                  item !== key,
                                                          ),
                                                )
                                            }
                                        />
                                    ),
                                )}
                            </div>
                        </fieldset>
                        {data.purpose === 'chat' ? (
                            <FieldGroup
                                title="Zugang"
                                description="Gilt zusätzlich zur Schutzstufe und lockert sie nie."
                            >
                                <RadioGroup
                                    legend="Wer darf das Modell verwenden?"
                                    name="access_scope"
                                    value={data.access_scope}
                                    onChange={(value) =>
                                        setData('access_scope', value as Access)
                                    }
                                    error={errors.access_scope}
                                    options={[
                                        {
                                            value: 'organization',
                                            label: 'Ganze Organisation',
                                        },
                                        {
                                            value: 'groups',
                                            label: 'Nur ausgewählte Gruppen',
                                            hint: 'Bei mehreren Gruppen genügt eine. Alle anderen sehen das Modell gesperrt.',
                                        },
                                    ]}
                                />
                                {data.access_scope === 'groups' ? (
                                    <div
                                        id="group_ids"
                                        className="flex flex-col gap-2"
                                    >
                                        <PickMany
                                            label="Gruppen"
                                            placeholder="Gruppe suchen"
                                            options={toOptions(groups)}
                                            value={data.group_ids}
                                            onChange={(value) =>
                                                setData('group_ids', value)
                                            }
                                        />
                                        {errors.group_ids ? (
                                            <p className="text-sm text-destructive">
                                                {errors.group_ids}
                                            </p>
                                        ) : null}
                                    </div>
                                ) : null}
                            </FieldGroup>
                        ) : null}
                        <fieldset className="flex flex-col gap-3">
                            <legend className="mb-2 font-semibold">
                                Betriebsorte
                            </legend>
                            <p className="text-sm text-muted-foreground">
                                Verwendet wird der interne Server vor einem
                                Anbieter, danach der Ort mit der kleinsten
                                Reihenfolge.
                            </p>
                            {endpoints.map((endpoint) => {
                                const row = deployment(endpoint.id);

                                return (
                                    <div
                                        key={endpoint.id}
                                        className="grid items-center gap-3 border-b border-border pb-3 sm:grid-cols-[1fr_16rem_6rem]"
                                    >
                                        <Checkbox
                                            label={endpoint.name}
                                            hint={
                                                endpoint.active
                                                    ? undefined
                                                    : 'nicht aktiv'
                                            }
                                            checked={row !== undefined}
                                            onChange={(event) =>
                                                setData(
                                                    'deployments',
                                                    event.target.checked
                                                        ? [
                                                              ...data.deployments,
                                                              {
                                                                  endpoint_id:
                                                                      endpoint.id,
                                                                  remote_model_name:
                                                                      null,
                                                                  priority: 100,
                                                              },
                                                          ]
                                                        : data.deployments.filter(
                                                              (item) =>
                                                                  item.endpoint_id !==
                                                                  endpoint.id,
                                                          ),
                                                )
                                            }
                                        />
                                        {row ? (
                                            <>
                                                <Input
                                                    aria-label={`Name des Modells bei ${endpoint.name}`}
                                                    placeholder="Name dort, falls anders"
                                                    value={
                                                        row.remote_model_name ??
                                                        ''
                                                    }
                                                    onChange={(event) =>
                                                        update(endpoint.id, {
                                                            remote_model_name:
                                                                event.target
                                                                    .value ||
                                                                null,
                                                        })
                                                    }
                                                />
                                                <Input
                                                    aria-label={`Reihenfolge von ${endpoint.name}`}
                                                    type="number"
                                                    min={1}
                                                    max={999}
                                                    value={row.priority}
                                                    onChange={(event) =>
                                                        update(endpoint.id, {
                                                            priority: Number(
                                                                event.target
                                                                    .value,
                                                            ),
                                                        })
                                                    }
                                                />
                                            </>
                                        ) : null}
                                    </div>
                                );
                            })}
                        </fieldset>
                    </CardContent>
                </Card>
            </EditForm>
        </Page>
    );
}

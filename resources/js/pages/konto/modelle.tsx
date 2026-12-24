import { router, useForm } from '@inertiajs/react';
import {
    Badge,
    Card,
    CardContent,
    CardHeader,
    EmptyState,
    IconButton,
    SortableList,
} from '@eduksx/ui';
import { Boxes, Star } from '@eduksx/ui/lucide';
import { EditForm, SelectField } from '@/components/form';
import Page from '@/components/page';
import { CAPABILITY_LABEL, LEVELS } from '@/lib/labels';
import type { ModelChoice } from '@/types/shared';

/** Grund, wenn das Modell bei keiner Schutzstufe wählbar ist. */
const lock = (model: ModelChoice): string | undefined =>
    LEVELS.some((level) => model.levels[level].allowed)
        ? undefined
        : model.levels.public.reason;

export default function MyModels({ models }: { models: ModelChoice[] }) {
    const form = useForm({
        favorite_ids: models
            .filter((model) => model.is_favorite && !lock(model))
            .map((model) => model.id),
        default_id:
            models.find((model) => model.is_default && !lock(model))?.id ?? '',
    });
    const { data, setData, errors } = form;
    const favorites = data.favorite_ids.flatMap(
        (id) => models.find((model) => model.id === id) ?? [],
    );
    const byName = models.toSorted((a, b) =>
        a.name.localeCompare(b.name, 'de-CH'),
    );

    return (
        <Page
            title="Meine Modelle"
            description="Favoriten stehen im Chat zuoberst. Ihr Standardmodell gilt, wenn Sie «Auto» wählen."
        >
            {models.length === 0 ? (
                <EmptyState
                    icon={<Boxes />}
                    title="Noch keine Modelle"
                    description="Die Administration hat noch kein Modell eingeschaltet."
                />
            ) : (
                <EditForm
                    form={form}
                    onCancel={() => router.visit('/')}
                    onSubmit={() => {
                        form.transform((values) => ({
                            ...values,
                            default_id: values.default_id || null,
                        }));
                        form.put('/konto/modelle', {
                            preserveScroll: true,
                            onSuccess: () => form.setDefaults(),
                        });
                    }}
                >
                    <Card>
                        <CardHeader title="Standardmodell" />
                        <CardContent>
                            <SelectField
                                id="default_id"
                                label="Mein Standardmodell"
                                hint="Ist es für die Schutzstufe nicht zulässig, gilt das Standardmodell der Verwaltung."
                                value={data.default_id}
                                onChange={(value) =>
                                    setData('default_id', value)
                                }
                                error={errors.default_id}
                                empty="Wie von der Verwaltung festgelegt"
                                options={byName.map((model) => ({
                                    value: model.id,
                                    label: lock(model)
                                        ? `${model.name}: ${lock(model)}`
                                        : model.name,
                                    disabled: lock(model) !== undefined,
                                }))}
                            />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader
                            title="Favoriten"
                            description="Mit dem Stern markieren, dann mit der Maus oder den Pfeilen ordnen."
                        />
                        <CardContent className="flex flex-col gap-6">
                            <div id="favorite_ids">
                                {favorites.length > 0 ? (
                                    <SortableList
                                        label="Reihenfolge der Favoriten"
                                        items={favorites.map((model) => ({
                                            id: model.id,
                                            label: model.name,
                                            text: model.name,
                                        }))}
                                        onReorder={(items) =>
                                            setData(
                                                'favorite_ids',
                                                items.map((item) => item.id),
                                            )
                                        }
                                    />
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        Noch keine Favoriten.
                                    </p>
                                )}
                                {errors.favorite_ids ? (
                                    <p className="text-sm text-destructive">
                                        {errors.favorite_ids}
                                    </p>
                                ) : null}
                            </div>
                            <ul
                                aria-label="Alle Modelle"
                                className="flex flex-col divide-y divide-border border-t border-border"
                            >
                                {byName.map((model) => {
                                    const marked = data.favorite_ids.includes(
                                        model.id,
                                    );

                                    return (
                                        <li
                                            key={model.id}
                                            className="flex items-center gap-3 py-3"
                                        >
                                            <IconButton
                                                size="icon-sm"
                                                variant="ghost"
                                                label={`Favorit: ${model.name}`}
                                                pressed={marked}
                                                disabled={
                                                    lock(model) !== undefined
                                                }
                                                icon={
                                                    <Star
                                                        className={
                                                            marked
                                                                ? 'fill-current'
                                                                : undefined
                                                        }
                                                    />
                                                }
                                                onClick={() =>
                                                    setData(
                                                        'favorite_ids',
                                                        marked
                                                            ? data.favorite_ids.filter(
                                                                  (id) =>
                                                                      id !==
                                                                      model.id,
                                                              )
                                                            : [
                                                                  ...data.favorite_ids,
                                                                  model.id,
                                                              ],
                                                    )
                                                }
                                            />
                                            <div className="min-w-0 flex-1">
                                                <p className="font-medium">
                                                    {model.name}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {lock(model) ??
                                                        model.description}
                                                </p>
                                            </div>
                                            <span className="hidden flex-wrap justify-end gap-1 sm:flex">
                                                {model.capabilities.map(
                                                    (key) => (
                                                        <Badge
                                                            key={key}
                                                            variant="outline"
                                                        >
                                                            {
                                                                CAPABILITY_LABEL[
                                                                    key
                                                                ]
                                                            }
                                                        </Badge>
                                                    ),
                                                )}
                                            </span>
                                        </li>
                                    );
                                })}
                            </ul>
                        </CardContent>
                    </Card>
                </EditForm>
            )}
        </Page>
    );
}

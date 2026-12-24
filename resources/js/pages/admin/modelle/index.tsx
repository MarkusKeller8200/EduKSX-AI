import { Link, router, useForm } from '@inertiajs/react';
import {
    Badge,
    Button,
    Card,
    CardContent,
    CardHeader,
    Switch,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Plus } from '@eduksx/ui/lucide';
import { SelectField } from '@/components/form';
import Page, { LinkButton } from '@/components/page';
import {
    CAPABILITY_LABEL,
    formatNumber,
    LEVEL_LABEL,
    LEVELS,
    PURPOSE_LABEL,
} from '@/lib/labels';
import type { Level } from '@/types/shared';

type Model = {
    id: string;
    name: string;
    identifier: string;
    origin: string | null;
    license: string | null;
    size: string | null;
    context: number | null;
    purpose: string;
    enabled: boolean;
    groups: string[] | null;
    capabilities: string[];
    endpoints: { name: string; active: boolean }[];
};

export default function Models({
    models,
    defaults,
}: {
    models: Model[];
    defaults: Partial<Record<Level, string>>;
}) {
    return (
        <Page
            title="Modelle"
            description="Neue Modelle sind ausgeschaltet, bis Lizenz und Qualität geprüft sind."
            actions={
                <LinkButton
                    href="/admin/modelle/neu"
                    icon={<Plus aria-hidden className="size-4" />}
                >
                    Neues Modell
                </LinkButton>
            }
        >
            <Table scrollLabel="Modelle">
                <TableHeader>
                    <TableRow>
                        <TableHead>Modell</TableHead>
                        <TableHead>Zweck und Fähigkeiten</TableHead>
                        <TableHead>Lizenz und Grösse</TableHead>
                        <TableHead>Betriebsorte</TableHead>
                        <TableHead>Zugang</TableHead>
                        <TableHead>Eingeschaltet</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {models.map((model) => (
                        <TableRow key={model.id}>
                            <TableCell>
                                <Link
                                    href={`/admin/modelle/${model.id}`}
                                    className="font-medium underline underline-offset-4"
                                >
                                    {model.name}
                                </Link>
                                <span className="block text-xs text-muted-foreground">
                                    {model.identifier}
                                </span>
                                <span className="block text-xs text-muted-foreground">
                                    {model.origin}
                                </span>
                            </TableCell>
                            <TableCell>
                                <span className="mb-1 block">
                                    {PURPOSE_LABEL[model.purpose]}
                                </span>
                                <span className="flex flex-wrap gap-1">
                                    {model.capabilities.map((key) => (
                                        <Badge key={key} variant="outline">
                                            {CAPABILITY_LABEL[key]}
                                        </Badge>
                                    ))}
                                </span>
                            </TableCell>
                            <TableCell>
                                {model.license ?? 'Lizenz noch prüfen'}
                                <span className="block text-xs text-muted-foreground">
                                    {[
                                        model.size,
                                        model.context
                                            ? `Kontext ${formatNumber(model.context)}`
                                            : null,
                                    ]
                                        .filter(Boolean)
                                        .join(', ')}
                                </span>
                            </TableCell>
                            <TableCell>
                                {model.endpoints.length === 0
                                    ? 'Keiner'
                                    : model.endpoints
                                          .map(
                                              (e) =>
                                                  `${e.name}${e.active ? '' : ' (nicht aktiv)'}`,
                                          )
                                          .join(', ')}
                            </TableCell>
                            <TableCell>
                                {model.groups === null
                                    ? 'Alle'
                                    : model.groups.length > 0
                                      ? `Nur ${model.groups.join(', ')}`
                                      : 'Niemand, die Gruppen sind gelöscht'}
                            </TableCell>
                            <TableCell>
                                <Switch
                                    checked={model.enabled}
                                    showState={false}
                                    label={
                                        <span className="sr-only">
                                            {model.name} einschalten
                                        </span>
                                    }
                                    onCheckedChange={(enabled) =>
                                        router.put(
                                            `/admin/modelle/${model.id}/schalter`,
                                            { enabled },
                                            { preserveScroll: true },
                                        )
                                    }
                                />
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <Defaults
                models={models.filter(
                    (model) => model.purpose === 'chat' && model.enabled,
                )}
                defaults={defaults}
            />
        </Page>
    );
}

function Defaults({
    models,
    defaults,
}: {
    models: Model[];
    defaults: Partial<Record<Level, string>>;
}) {
    const form = useForm({
        defaults: Object.fromEntries(
            LEVELS.map((level) => [level, defaults[level] ?? '']),
        ) as Record<Level, string>,
    });
    const errors = form.errors as Record<string, string>;

    return (
        <Card>
            <CardHeader
                title="Standardmodell je Schutzstufe"
                description="Gilt, wenn niemand ein Modell wählt. Ohne Angabe antwortet das erste passende Modell."
            />
            <CardContent>
                <form
                    className="flex flex-col gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.transform((data) => ({
                            defaults: Object.fromEntries(
                                Object.entries(data.defaults).map(
                                    ([level, id]) => [level, id || null],
                                ),
                            ),
                        }));
                        form.put('/admin/modelle/standard', {
                            preserveScroll: true,
                        });
                    }}
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        {LEVELS.map((level) => (
                            <SelectField
                                key={level}
                                id={`default-${level}`}
                                label={LEVEL_LABEL[level]}
                                value={form.data.defaults[level]}
                                onChange={(value) =>
                                    form.setData('defaults', {
                                        ...form.data.defaults,
                                        [level]: value,
                                    })
                                }
                                error={errors[`defaults.${level}`]}
                                empty="Automatisch"
                                options={models.map((model) => ({
                                    value: model.id,
                                    label: model.name,
                                }))}
                            />
                        ))}
                    </div>
                    <Button
                        type="submit"
                        variant="outline"
                        className="self-start"
                        loading={form.processing}
                    >
                        Standardmodelle speichern
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

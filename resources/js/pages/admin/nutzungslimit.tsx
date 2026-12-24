import { useForm } from '@inertiajs/react';
import {
    Card,
    CardContent,
    CardHeader,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { EditForm, SelectField, TextField } from '@/components/form';
import Page from '@/components/page';
import { count } from '@/lib/labels';

type Props = {
    settings: {
        usage_limit_tokens: number | null;
        usage_window_hours: number;
        lock_version: number;
    };
    windows: number[];
    minimum: number;
    groups: {
        id: string;
        name: string;
        limit: number | null;
        members: number;
    }[];
};

export default function UsageLimit({
    settings,
    windows,
    minimum,
    groups,
}: Props) {
    const form = useForm({
        usage_limit_tokens: String(settings.usage_limit_tokens ?? ''),
        usage_window_hours: String(settings.usage_window_hours),
        groups: groups.map((group) => ({
            id: group.id,
            limit: String(group.limit ?? ''),
        })),
    });
    const { data, setData } = form;
    const errors = form.errors as Partial<Record<string, string>>;

    return (
        <Page
            title="Nutzungslimit"
            description="Begrenzt, wie viel in einem gleitenden Zeitfenster gerechnet wird. Den Verbrauch sieht nur jede Person selbst."
        >
            <EditForm
                form={form}
                onSubmit={() => {
                    form.transform((values) => ({
                        ...values,
                        usage_limit_tokens: values.usage_limit_tokens || null,
                        groups: values.groups.map((group) => ({
                            ...group,
                            limit: group.limit || null,
                        })),
                        lock_version: settings.lock_version,
                    }));
                    form.put('/admin/nutzungslimit', {
                        preserveScroll: true,
                        onSuccess: () => form.setDefaults(),
                    });
                }}
            >
                <Card>
                    <CardHeader title="Pro Person" />
                    <CardContent className="flex flex-col gap-6">
                        <TextField
                            id="usage_limit_tokens"
                            type="number"
                            min={1000}
                            label="Tokens pro Person"
                            hint="Leer lassen, um das Limit auszuschalten. Ein Token entspricht etwa drei bis vier Buchstaben. Gezählt werden Frage, bisheriger Verlauf, Anhänge und Antwort."
                            value={data.usage_limit_tokens}
                            onChange={(value) =>
                                setData('usage_limit_tokens', value)
                            }
                            error={errors.usage_limit_tokens}
                        />
                        <SelectField
                            id="usage_window_hours"
                            label="Zeitfenster"
                            hint="Gilt auch für die Gruppen. Danach wird der Verbrauch gelöscht."
                            value={data.usage_window_hours}
                            onChange={(value) =>
                                setData('usage_window_hours', value)
                            }
                            error={errors.usage_window_hours}
                            options={windows.map((hours) => ({
                                value: String(hours),
                                label: count(hours, 'Stunde', 'Stunden'),
                            }))}
                            required
                        />
                    </CardContent>
                </Card>
                {groups.length > 0 ? (
                    <Card>
                        <CardHeader title="Pro Gruppe, für alle Mitglieder zusammen" />
                        <CardContent
                            id="groups"
                            className="flex flex-col gap-4"
                        >
                            <p className="text-sm text-muted-foreground">
                                Wirkt erst ab {minimum} Mitgliedern. In
                                kleineren Gruppen wäre erkennbar, wer wie viel
                                braucht.
                            </p>
                            <Table scrollLabel="Limit pro Gruppe">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Gruppe</TableHead>
                                        <TableHead>Tokens</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {groups.map((group, index) => (
                                        <TableRow key={group.id}>
                                            <TableCell>
                                                <span className="font-medium">
                                                    {group.name}
                                                </span>
                                                <span className="block text-xs text-muted-foreground">
                                                    {count(
                                                        group.members,
                                                        'Mitglied',
                                                        'Mitglieder',
                                                    )}
                                                </span>
                                            </TableCell>
                                            <TableCell className="min-w-44">
                                                <TextField
                                                    id={`groups.${index}.limit`}
                                                    type="number"
                                                    min={1000}
                                                    label={`Limit für «${group.name}»`}
                                                    value={
                                                        data.groups[index].limit
                                                    }
                                                    onChange={(value) =>
                                                        setData(
                                                            'groups',
                                                            data.groups.map(
                                                                (entry, i) =>
                                                                    i === index
                                                                        ? {
                                                                              ...entry,
                                                                              limit: value,
                                                                          }
                                                                        : entry,
                                                            ),
                                                        )
                                                    }
                                                    error={
                                                        errors[
                                                            `groups.${index}.limit`
                                                        ]
                                                    }
                                                />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                ) : null}
            </EditForm>
        </Page>
    );
}

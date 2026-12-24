import { router, useForm } from '@inertiajs/react';
import { Card, CardContent, DeleteButton, Switch } from '@eduksx/ui';
import {
    EditForm,
    LevelField,
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/form';
import Page from '@/components/page';
import { TOOL_KIND_OPTIONS } from '@/lib/labels';
import type { Level } from '@/types/shared';

type Tool = {
    id: string;
    name: string;
    tool_kind: string;
    description: string | null;
    server_url: string | null;
    secret_reference: string | null;
    max_protection_level: Level;
    is_enabled: boolean;
    lock_version: number;
};

export default function EditTool({ tool }: { tool: Tool | null }) {
    const form = useForm({
        name: tool?.name ?? '',
        tool_kind: tool?.tool_kind ?? 'eduksx',
        description: tool?.description ?? '',
        server_url: tool?.server_url ?? '',
        secret_reference: tool?.secret_reference ?? '',
        max_protection_level: tool?.max_protection_level ?? ('public' as Level),
        is_enabled: tool?.is_enabled ?? false,
        lock_version: tool?.lock_version ?? 1,
    });
    const { data, setData, errors } = form;

    return (
        <Page
            title={tool ? tool.name : 'Neues Werkzeug'}
            actions={
                tool ? (
                    <DeleteButton
                        size="default"
                        itemKind="Werkzeug"
                        itemName={tool.name}
                        onDelete={() =>
                            router.delete(`/admin/werkzeuge/${tool.id}`)
                        }
                    />
                ) : null
            }
        >
            <EditForm
                form={form}
                onCancel={() => router.visit('/admin/werkzeuge')}
                onSubmit={() =>
                    tool
                        ? form.put(`/admin/werkzeuge/${tool.id}`)
                        : form.post('/admin/werkzeuge')
                }
            >
                <Card>
                    <CardContent className="flex flex-col gap-6 pt-6">
                        <TextField
                            id="name"
                            label="Name"
                            value={data.name}
                            onChange={(v) => setData('name', v)}
                            error={errors.name}
                            required
                        />
                        <SelectField
                            id="tool_kind"
                            label="Art"
                            value={data.tool_kind}
                            onChange={(v) =>
                                setData((all) => ({
                                    ...all,
                                    tool_kind: v,
                                    max_protection_level:
                                        v === 'web_search'
                                            ? 'public'
                                            : all.max_protection_level,
                                }))
                            }
                            error={errors.tool_kind}
                            options={TOOL_KIND_OPTIONS}
                            required
                        />
                        <TextAreaField
                            id="description"
                            label="Beschreibung"
                            value={data.description}
                            onChange={(v) => setData('description', v)}
                            error={errors.description}
                            maxLength={500}
                        />
                        <TextField
                            id="server_url"
                            type="url"
                            label="Adresse"
                            hint={
                                data.tool_kind === 'web_search'
                                    ? 'Adresse des SearXNG-Servers, mit eingeschalteter Ausgabe als JSON'
                                    : 'Adresse des MCP-Servers, meist mit /mcp am Schluss'
                            }
                            value={data.server_url}
                            onChange={(v) => setData('server_url', v)}
                            error={errors.server_url}
                        />
                        <TextField
                            id="secret_reference"
                            label="Verweis auf den Zugangsschlüssel"
                            hint="Nur wenn der Server einen Schlüssel verlangt. Den Schlüssel selbst nie hier eintragen."
                            value={data.secret_reference}
                            onChange={(v) =>
                                setData('secret_reference', v.toUpperCase())
                            }
                            error={errors.secret_reference}
                        />
                        <LevelField
                            id="max_protection_level"
                            label="Zulässig bis Schutzstufe"
                            value={data.max_protection_level}
                            onChange={(v) => setData('max_protection_level', v)}
                            error={errors.max_protection_level}
                        />
                        <Switch
                            checked={data.is_enabled}
                            onCheckedChange={(v) => setData('is_enabled', v)}
                            label="Eingeschaltet"
                        />
                    </CardContent>
                </Card>
            </EditForm>
        </Page>
    );
}

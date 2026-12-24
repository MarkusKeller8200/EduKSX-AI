import { router, useForm } from '@inertiajs/react';
import {
    Alert,
    Button,
    Card,
    CardContent,
    DeleteButton,
    FieldGroup,
    Switch,
} from '@eduksx/ui';
import { Plug } from '@eduksx/ui/lucide';
import { useState } from 'react';
import {
    EditForm,
    LevelField,
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/form';
import Page from '@/components/page';
import {
    APPROVAL_OPTIONS,
    DPA_OPTIONS,
    formatDate,
    KIND_OPTIONS,
} from '@/lib/labels';
import type { Level } from '@/types/shared';

type Endpoint = {
    id: string;
    name: string;
    endpoint_kind: string;
    location: string | null;
    base_url: string;
    api_style: 'openai' | 'demo';
    secret_reference: string | null;
    infrastructure: string | null;
    certifications: string | null;
    subject_to_cloud_act: boolean;
    dpa_status: string;
    max_protection_level: Level;
    approval_status: string;
    approved_on: string | null;
    is_active: boolean;
    provider_url: string | null;
    remarks: string | null;
    lock_version: number;
};

export default function EditEndpoint({
    endpoint,
    secretMissing,
}: {
    endpoint: Endpoint | null;
    secretMissing: boolean;
}) {
    const [testing, setTesting] = useState(false);
    const form = useForm({
        name: endpoint?.name ?? '',
        endpoint_kind: endpoint?.endpoint_kind ?? 'internal',
        location: endpoint?.location ?? '',
        base_url: endpoint?.base_url ?? '',
        secret_reference: endpoint?.secret_reference ?? '',
        infrastructure: endpoint?.infrastructure ?? '',
        certifications: endpoint?.certifications ?? '',
        subject_to_cloud_act: endpoint?.subject_to_cloud_act ?? false,
        dpa_status: endpoint?.dpa_status ?? 'open',
        max_protection_level:
            endpoint?.max_protection_level ?? ('public' as Level),
        approval_status: endpoint?.approval_status ?? 'in_review',
        is_active: endpoint?.is_active ?? false,
        provider_url: endpoint?.provider_url ?? '',
        remarks: endpoint?.remarks ?? '',
    });
    const { data, setData, errors } = form;

    return (
        <Page
            title={endpoint ? endpoint.name : 'Neuer Betriebsort'}
            actions={
                endpoint ? (
                    <>
                        <DeleteButton
                            size="default"
                            itemKind="Betriebsort"
                            itemName={endpoint.name}
                            consequence="Modelle laufen dort nicht mehr. Frühere Antworten behalten den Namen."
                            onDelete={() =>
                                router.delete(
                                    `/admin/betriebsorte/${endpoint.id}`,
                                )
                            }
                        />
                        <Button
                            variant="outline"
                            icon={<Plug />}
                            loading={testing}
                            onClick={() =>
                                router.post(
                                    `/admin/betriebsorte/${endpoint.id}/pruefen`,
                                    {},
                                    {
                                        preserveState: true,
                                        onStart: () => setTesting(true),
                                        onFinish: () => setTesting(false),
                                    },
                                )
                            }
                        >
                            Verbindung testen
                        </Button>
                    </>
                ) : null
            }
        >
            {endpoint?.api_style === 'demo' ? (
                <Alert variant="info" title="Simuliertes Modell">
                    Dieser Betriebsort gehört zur Vorführung. Adresse und
                    Schlüssel werden nicht verwendet.
                </Alert>
            ) : null}
            {secretMissing ? (
                <Alert variant="warning" title="Zugangsschlüssel fehlt">
                    Der Betrieb setzt auf dem Server die Variable{' '}
                    <code>AI_SECRET_{endpoint?.secret_reference}</code>.
                </Alert>
            ) : null}
            <EditForm
                form={form}
                onCancel={() => router.visit('/admin/betriebsorte')}
                onSubmit={() => {
                    form.transform((values) => ({
                        ...values,
                        lock_version: endpoint?.lock_version,
                    }));
                    if (endpoint) {
                        form.put(`/admin/betriebsorte/${endpoint.id}`, {
                            onSuccess: () => form.setDefaults(),
                        });
                    } else {
                        form.post('/admin/betriebsorte');
                    }
                }}
            >
                <Card>
                    <CardContent className="flex flex-col gap-8 pt-6">
                        <FieldGroup title="Ort und Adresse">
                            <TextField
                                id="name"
                                label="Name"
                                value={data.name}
                                onChange={(v) => setData('name', v)}
                                error={errors.name}
                                required
                            />
                            <SelectField
                                id="endpoint_kind"
                                label="Art"
                                value={data.endpoint_kind}
                                onChange={(v) => setData('endpoint_kind', v)}
                                error={errors.endpoint_kind}
                                options={KIND_OPTIONS}
                                required
                            />
                            <TextField
                                id="location"
                                label="Standort"
                                hint="Steht bei jeder Antwort"
                                value={data.location}
                                onChange={(v) => setData('location', v)}
                                error={errors.location}
                            />
                            <TextField
                                id="base_url"
                                label="Adresse der Schnittstelle"
                                hint="Kompatibel mit OpenAI, meist mit /v1 am Schluss. Interne Adressen gibt der Betrieb in AI_INTERNAL_HOSTS frei."
                                type="url"
                                value={data.base_url}
                                onChange={(v) => setData('base_url', v)}
                                error={errors.base_url}
                                required
                            />
                            <TextField
                                id="secret_reference"
                                label="Verweis auf den Zugangsschlüssel"
                                hint="Zum Beispiel INFOMANIAK für die Variable AI_SECRET_INFOMANIAK. Den Schlüssel selbst nie hier eintragen."
                                value={data.secret_reference}
                                onChange={(v) =>
                                    setData('secret_reference', v.toUpperCase())
                                }
                                error={errors.secret_reference}
                            />
                        </FieldGroup>
                        <FieldGroup title="Nachweise">
                            <TextField
                                id="infrastructure"
                                label="Infrastruktur"
                                value={data.infrastructure}
                                onChange={(v) => setData('infrastructure', v)}
                                error={errors.infrastructure}
                            />
                            <TextField
                                id="certifications"
                                label="Zertifikate"
                                value={data.certifications}
                                onChange={(v) => setData('certifications', v)}
                                error={errors.certifications}
                            />
                            <TextField
                                id="provider_url"
                                label="Website des Anbieters"
                                type="url"
                                value={data.provider_url}
                                onChange={(v) => setData('provider_url', v)}
                                error={errors.provider_url}
                            />
                            <Switch
                                checked={data.subject_to_cloud_act}
                                onCheckedChange={(v) =>
                                    setData('subject_to_cloud_act', v)
                                }
                                label="Untersteht dem US CLOUD Act"
                            />
                            <TextAreaField
                                id="remarks"
                                label="Bemerkungen"
                                value={data.remarks}
                                onChange={(v) => setData('remarks', v)}
                                error={errors.remarks}
                                maxLength={1000}
                            />
                        </FieldGroup>
                        <FieldGroup
                            title="Freigabe"
                            description="Anbieter brauchen einen Vertrag zur Auftragsdatenbearbeitung. «Besonders schützenswert» läuft nur auf dem internen Server."
                        >
                            <SelectField
                                id="dpa_status"
                                label="Vertrag zur Auftragsdatenbearbeitung"
                                value={data.dpa_status}
                                onChange={(v) => setData('dpa_status', v)}
                                error={errors.dpa_status}
                                options={DPA_OPTIONS}
                                required
                            />
                            <LevelField
                                id="max_protection_level"
                                label="Zulässig bis Schutzstufe"
                                value={data.max_protection_level}
                                onChange={(v) =>
                                    setData('max_protection_level', v)
                                }
                                error={errors.max_protection_level}
                            />
                            <SelectField
                                id="approval_status"
                                label="Freigabe"
                                hint={
                                    endpoint?.approved_on
                                        ? `Freigegeben am ${formatDate(endpoint.approved_on)}`
                                        : undefined
                                }
                                value={data.approval_status}
                                onChange={(v) => setData('approval_status', v)}
                                error={errors.approval_status}
                                options={APPROVAL_OPTIONS}
                                required
                            />
                            <div id="is_active">
                                <Switch
                                    checked={data.is_active}
                                    onCheckedChange={(v) =>
                                        setData('is_active', v)
                                    }
                                    label="Aktiv"
                                />
                                {errors.is_active ? (
                                    <p className="text-sm text-destructive">
                                        {errors.is_active}
                                    </p>
                                ) : null}
                            </div>
                        </FieldGroup>
                    </CardContent>
                </Card>
            </EditForm>
        </Page>
    );
}

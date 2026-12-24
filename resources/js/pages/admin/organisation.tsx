import { useForm } from '@inertiajs/react';
import { Card, CardContent, FieldGroup } from '@eduksx/ui';
import { EditForm, TextAreaField, TextField } from '@/components/form';
import Page from '@/components/page';

type Settings = {
    display_name: string;
    postal_address: string | null;
    phone: string | null;
    email: string | null;
    website: string | null;
    model_instructions: string | null;
    lock_version: number;
};

export default function Organization({ settings }: { settings: Settings }) {
    const form = useForm({
        display_name: settings.display_name,
        postal_address: settings.postal_address ?? '',
        phone: settings.phone ?? '',
        email: settings.email ?? '',
        website: settings.website ?? '',
        model_instructions: settings.model_instructions ?? '',
        lock_version: settings.lock_version,
    });
    const { data, setData, errors } = form;

    return (
        <Page
            title="Organisation"
            description="Angaben der Schule und Hinweis an jedes Modell"
        >
            <EditForm
                form={form}
                onSubmit={() => {
                    form.transform((values) => ({
                        ...values,
                        lock_version: settings.lock_version,
                    }));
                    form.put('/admin/organisation', {
                        preserveScroll: true,
                        onSuccess: () => form.setDefaults(),
                    });
                }}
            >
                <Card>
                    <CardContent className="flex flex-col gap-8 pt-6">
                        <FieldGroup title="Angaben">
                            <TextField
                                id="display_name"
                                label="Name der Schule"
                                value={data.display_name}
                                onChange={(v) => setData('display_name', v)}
                                error={errors.display_name}
                                required
                            />
                            <TextField
                                id="postal_address"
                                label="Adresse"
                                value={data.postal_address}
                                onChange={(v) => setData('postal_address', v)}
                                error={errors.postal_address}
                            />
                            <TextField
                                id="phone"
                                label="Telefon"
                                type="tel"
                                value={data.phone}
                                onChange={(v) => setData('phone', v)}
                                error={errors.phone}
                            />
                            <TextField
                                id="email"
                                label="E-Mail"
                                type="email"
                                value={data.email}
                                onChange={(v) => setData('email', v)}
                                error={errors.email}
                            />
                            <TextField
                                id="website"
                                label="Website"
                                type="url"
                                value={data.website}
                                onChange={(v) => setData('website', v)}
                                error={errors.website}
                            />
                        </FieldGroup>
                        <FieldGroup
                            title="Hinweis an das Modell"
                            description="Steht vor jeder Unterhaltung, zum Beispiel zu Ton und Schreibweise. Bitte ohne Personendaten."
                        >
                            <TextAreaField
                                id="model_instructions"
                                label="Hinweis"
                                rows={5}
                                maxLength={1000}
                                value={data.model_instructions}
                                onChange={(v) =>
                                    setData('model_instructions', v)
                                }
                                error={errors.model_instructions}
                            />
                        </FieldGroup>
                    </CardContent>
                </Card>
            </EditForm>
        </Page>
    );
}

import { useForm } from '@inertiajs/react';
import { Card, CardContent, FieldGroup, Switch } from '@eduksx/ui';
import { EditForm, LevelField, TextField } from '@/components/form';
import Page from '@/components/page';
import type { Level } from '@/types/shared';

type Settings = {
    retention_days: number;
    default_protection_level: Level;
    usage_logging: 'metadata' | 'off';
    personal_data_check: boolean;
    show_error_notice: boolean;
    lock_version: number;
};

export default function Privacy({ settings }: { settings: Settings }) {
    const form = useForm({
        ...settings,
        retention_days: String(settings.retention_days),
    });
    const { data, setData, errors } = form;

    return (
        <Page
            title="Datenschutzregeln"
            description="Gelten für alle Unterhaltungen der Organisation"
        >
            <EditForm
                form={form}
                onSubmit={() => {
                    form.transform((values) => ({
                        ...values,
                        lock_version: settings.lock_version,
                    }));
                    form.put('/admin/datenschutz', {
                        preserveScroll: true,
                        onSuccess: () => form.setDefaults(),
                    });
                }}
            >
                <Card>
                    <CardContent className="flex flex-col gap-8 pt-6">
                        <FieldGroup title="Aufbewahrung">
                            <TextField
                                id="retention_days"
                                type="number"
                                min={1}
                                max={365}
                                label="Tage ohne Änderung, bis eine Unterhaltung gelöscht wird"
                                hint="1 bis 365. Angeheftete Unterhaltungen werden 365 Tage nach der letzten Nachricht gelöscht."
                                value={data.retention_days}
                                onChange={(v) => setData('retention_days', v)}
                                error={errors.retention_days}
                                required
                            />
                        </FieldGroup>
                        <FieldGroup title="Schutz beim Schreiben">
                            <LevelField
                                id="default_protection_level"
                                label="Schutzstufe neuer Unterhaltungen"
                                value={data.default_protection_level}
                                onChange={(v) =>
                                    setData('default_protection_level', v)
                                }
                                error={errors.default_protection_level}
                            />
                            <Switch
                                checked={data.personal_data_check}
                                onCheckedChange={(v) =>
                                    setData('personal_data_check', v)
                                }
                                label="Vor dem Senden auf Personendaten prüfen"
                                hint="Findet zum Beispiel AHV-Nummern, Geburtsdaten und Hinweise auf Gesundheit, in der Frage, in Anhängen und bei einem Anbieter auch in gefundenen Abschnitten. Die Prüfung läuft auf diesem Server und findet nicht alles."
                            />
                            <Switch
                                checked={data.show_error_notice}
                                onCheckedChange={(v) =>
                                    setData('show_error_notice', v)
                                }
                                label="Hinweis «KI kann sich irren» anzeigen"
                            />
                        </FieldGroup>
                        <FieldGroup title="Protokoll">
                            <Switch
                                checked={data.usage_logging === 'metadata'}
                                onCheckedChange={(v) =>
                                    setData(
                                        'usage_logging',
                                        v ? 'metadata' : 'off',
                                    )
                                }
                                label="Nutzung zählen"
                                hint="Zeitpunkt, Modell, Schutzstufe, Tokens und Dauer, nie Inhalte. Ausgeschaltet fehlen die Zahlen im Systemzustand."
                            />
                        </FieldGroup>
                    </CardContent>
                </Card>
            </EditForm>
        </Page>
    );
}

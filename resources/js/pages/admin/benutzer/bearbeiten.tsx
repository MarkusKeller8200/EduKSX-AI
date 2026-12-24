import { router, useForm } from '@inertiajs/react';
import {
    Alert,
    AlertDialog,
    Button,
    Card,
    CardContent,
    CardHeader,
    CopyField,
    DeleteButton,
    RadioGroup,
} from '@eduksx/ui';
import { useState } from 'react';
import { OnOffBadge } from '@/components/badges';
import { EditForm, TextField, toOptions, PickMany } from '@/components/form';
import Page from '@/components/page';
import { count } from '@/lib/labels';
import type { Option } from '@/types/shared';

type Account = {
    id: string;
    name: string;
    email: string;
    role_id: string;
    group_ids: string[];
    blocked: boolean;
    has_password: boolean;
    two_factor: boolean;
    passkeys: number;
    self: boolean;
    demo: boolean;
    lock_version: number;
    restricted: boolean;
};

export default function EditUser({
    account,
    roles,
    groups,
    setupLink,
}: {
    account: Account | null;
    roles: (Option & { description: string | null })[];
    groups: Option[];
    setupLink?: string | null;
}) {
    const form = useForm({
        name: account?.name ?? '',
        email: account?.email ?? '',
        role_id: account?.role_id ?? '',
        group_ids: account?.group_ids ?? [],
    });
    const [confirm, setConfirm] = useState<'block' | 'reset' | null>(null);
    const { data, setData, errors } = form;

    return (
        <Page
            title={account ? account.name : 'Neues Konto'}
            description={
                account
                    ? undefined
                    : 'Die Person setzt ihr Passwort selbst über einen Link.'
            }
            actions={
                account && !account.self && !account.restricted ? (
                    <DeleteButton
                        size="default"
                        itemKind="Konto"
                        itemName={account.name}
                        consequence="Unterhaltungen und private Sammlungen werden gelöscht. Freigegebene Assistenten und Sammlungen gehen an Sie über."
                        onDelete={() =>
                            router.delete(`/admin/benutzer/${account.id}`)
                        }
                    />
                ) : null
            }
        >
            {setupLink ? (
                <Alert variant="warning" title="Link zum Setzen des Passworts">
                    <p className="mb-2">
                        Gilt 72 Stunden und nur einmal. Geben Sie ihn der Person
                        persönlich oder über einen geschützten Kanal.
                    </p>
                    <CopyField
                        value={setupLink}
                        label="Link zum Setzen des Passworts"
                    />
                </Alert>
            ) : null}
            {account?.restricted ? (
                <Alert variant="info" title="Bearbeitung eingeschränkt">
                    Das Konto lässt sich nicht ändern oder löschen, bis die
                    Rolle «Datenschutz» die Einschränkung aufhebt. Sperren
                    bleibt möglich.
                </Alert>
            ) : null}
            <EditForm
                form={form}
                saveLabel={account ? 'Speichern' : 'Konto anlegen'}
                onCancel={() => router.visit('/admin/benutzer')}
                onSubmit={() => {
                    form.transform((values) => ({
                        ...values,
                        lock_version: account?.lock_version,
                    }));
                    if (account) {
                        form.put(`/admin/benutzer/${account.id}`, {
                            onSuccess: () => form.setDefaults(),
                        });
                    } else {
                        form.post('/admin/benutzer');
                    }
                }}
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
                        <TextField
                            id="email"
                            type="email"
                            label="E-Mail"
                            value={data.email}
                            onChange={(v) => setData('email', v)}
                            error={errors.email}
                            required
                        />
                        <div id="role_id">
                            <RadioGroup
                                legend="Rolle"
                                name="role_id"
                                value={data.role_id || null}
                                onChange={(v) => setData('role_id', v)}
                                error={errors.role_id}
                                required
                                options={roles.map((role) => ({
                                    value: role.id,
                                    label: role.name,
                                    hint: role.description,
                                }))}
                            />
                        </div>
                        {groups.length > 0 ? (
                            <PickMany
                                label="Gruppen"
                                placeholder="Gruppe suchen"
                                options={toOptions(groups)}
                                value={data.group_ids}
                                onChange={(v) => setData('group_ids', v)}
                            />
                        ) : null}
                    </CardContent>
                </Card>
            </EditForm>
            {account && !account.self ? (
                <Card>
                    <CardHeader
                        title="Anmeldung"
                        action={
                            <OnOffBadge
                                on={!account.blocked}
                                labels={['Offen', 'Gesperrt']}
                            />
                        }
                    />
                    <CardContent className="flex flex-col gap-4">
                        <p className="text-sm text-muted-foreground">
                            {account.demo
                                ? 'Demo-Konto ohne Passwort.'
                                : `${account.has_password ? 'Passwort gesetzt' : 'Kein Passwort gesetzt'}, ${count(account.passkeys, 'Passkey', 'Passkeys')}, Authenticator-App ${account.two_factor ? 'eingerichtet' : 'nicht eingerichtet'}.`}
                        </p>
                        <div className="flex flex-wrap gap-2">
                            {!account.demo && !account.restricted ? (
                                <Button
                                    variant="outline"
                                    onClick={() => setConfirm('reset')}
                                >
                                    Anmeldung zurücksetzen
                                </Button>
                            ) : null}
                            <Button
                                variant="outline"
                                onClick={() =>
                                    account.blocked
                                        ? router.put(
                                              `/admin/benutzer/${account.id}/sperre`,
                                              { blocked: false },
                                          )
                                        : setConfirm('block')
                                }
                            >
                                {account.blocked
                                    ? 'Konto öffnen'
                                    : 'Konto sperren'}
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            ) : null}
            {account ? (
                <AlertDialog
                    open={confirm !== null}
                    onOpenChange={(open) => !open && setConfirm(null)}
                    title={
                        confirm === 'block'
                            ? `Konto «${account.name}» sperren?`
                            : `Anmeldung von «${account.name}» zurücksetzen?`
                    }
                    description={
                        confirm === 'block'
                            ? 'Die Person wird sofort abgemeldet und kann sich nicht mehr anmelden.'
                            : 'Passwort, Passkeys und Authenticator-App werden entfernt. Sie erhalten einen neuen Link für die Person.'
                    }
                    confirmLabel={
                        confirm === 'block' ? 'Sperren' : 'Zurücksetzen'
                    }
                    onConfirm={() => {
                        if (confirm === 'block') {
                            router.put(`/admin/benutzer/${account.id}/sperre`, {
                                blocked: true,
                            });
                        } else {
                            router.post(
                                `/admin/benutzer/${account.id}/zuruecksetzen`,
                            );
                        }
                        setConfirm(null);
                    }}
                />
            ) : null}
        </Page>
    );
}

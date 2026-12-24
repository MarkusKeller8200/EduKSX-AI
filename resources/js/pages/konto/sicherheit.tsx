import { router, useForm, usePage } from '@inertiajs/react';
import {
    Alert,
    Button,
    Card,
    CardContent,
    CardHeader,
    CopyField,
    DeleteButton,
} from '@eduksx/ui';
import { KeyRound, Smartphone } from '@eduksx/ui/lucide';
import { useState } from 'react';
import { OnOffBadge } from '@/components/badges';
import { TextField } from '@/components/form';
import Page from '@/components/page';
import { sendJson } from '@/lib/api';
import { formatDate } from '@/lib/labels';
import {
    createPasskey,
    passkeyMessage,
    passkeysSupported,
} from '@/lib/passkey';
import type { SharedProps } from '@/types/shared';

type Props = {
    passkeysAvailable: boolean;
    passkeys: {
        id: string;
        label: string;
        created_on: string;
    }[];
    twoFactor: boolean;
    recoveryCodesLeft: number;
    secondFactorPassed: boolean;
    mayChange: boolean;
    hasPassword: boolean;
    setup: { secret: string; uri: string } | null;
    recoveryCodes: string[] | null;
};

export default function Security(props: Props) {
    const { errors, demo } = usePage<SharedProps>().props;

    return (
        <Page
            title="Konto und Sicherheit"
            description="So melden Sie sich an. Ein Passkey ist am einfachsten und am sichersten."
        >
            {errors.session ? (
                <Alert variant="destructive" announce>
                    {errors.session}
                </Alert>
            ) : null}
            {!props.mayChange ? (
                <Alert
                    variant="info"
                    title="Nur ansehen"
                    action={
                        demo ? undefined : (
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => router.post('/abmelden')}
                            >
                                Abmelden
                            </Button>
                        )
                    }
                >
                    {demo
                        ? 'Demo-Konten haben keine eigenen Anmeldedaten.'
                        : 'Für Änderungen melden Sie sich neu mit dem zweiten Faktor an. Danach haben Sie zehn Minuten Zeit.'}
                </Alert>
            ) : null}
            {props.recoveryCodes ? (
                <RecoveryCodes codes={props.recoveryCodes} />
            ) : null}
            <div className="grid items-start gap-6 lg:grid-cols-2">
                <PasskeyCard {...props} />
                <AppCard {...props} />
                <PasswordCard {...props} />
            </div>
        </Page>
    );
}

function RecoveryCodes({ codes }: { codes: string[] }) {
    return (
        <Alert variant="warning" title="Wiederherstellungscodes jetzt sichern">
            <p>
                Jeder Code gilt einmal, falls Sie das Gerät verlieren. Sie sehen
                die Codes nur jetzt.
            </p>
            <ul className="my-3 grid grid-cols-2 gap-1 font-mono text-sm">
                {codes.map((code) => (
                    <li key={code}>{code}</li>
                ))}
            </ul>
            <Button
                size="sm"
                variant="outline"
                onClick={() =>
                    void navigator.clipboard.writeText(codes.join('\n'))
                }
            >
                Alle kopieren
            </Button>
        </Alert>
    );
}

function PasskeyCard({ passkeysAvailable, passkeys, mayChange }: Props) {
    const { errors } = usePage<SharedProps>().props;
    const [label, setLabel] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const add = async (): Promise<void> => {
        setError(null);
        setBusy(true);
        try {
            const response = await createPasskey(
                await sendJson('POST', '/konto/passkeys/optionen'),
            );
            router.post(
                '/konto/passkeys',
                { response, label: label.trim() || 'Mein Passkey' },
                {
                    onSuccess: () => setLabel(''),
                    onFinish: () => setBusy(false),
                },
            );
        } catch (reason) {
            setError(passkeyMessage(reason));
            setBusy(false);
        }
    };

    return (
        <Card>
            <CardHeader
                title="Passkeys"
                description="Anmelden mit Fingerabdruck, Gesicht oder PIN des Geräts"
            />
            <CardContent className="flex flex-col gap-4">
                {passkeys.length > 0 ? (
                    <ul className="flex flex-col divide-y divide-border">
                        {passkeys.map((passkey) => (
                            <li
                                key={passkey.id}
                                className="flex items-center justify-between gap-3 py-2"
                            >
                                <span className="flex items-center gap-2 text-sm">
                                    <KeyRound aria-hidden className="size-4" />
                                    <span>
                                        {passkey.label}
                                        <span className="block text-xs text-muted-foreground">
                                            eingerichtet am{' '}
                                            {formatDate(passkey.created_on)}
                                        </span>
                                    </span>
                                </span>
                                <DeleteButton
                                    iconOnly
                                    itemKind="Passkey"
                                    itemName={passkey.label}
                                    consequence="Mit diesem Passkey ist danach keine Anmeldung mehr möglich."
                                    disabled={!mayChange}
                                    onDelete={() =>
                                        router.delete(
                                            `/konto/passkeys/${passkey.id}`,
                                        )
                                    }
                                />
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Noch kein Passkey eingerichtet.
                    </p>
                )}
                {!passkeysAvailable ? (
                    <Alert variant="info">
                        Passkeys brauchen HTTPS oder die Adresse «localhost».
                    </Alert>
                ) : mayChange && passkeysSupported() ? (
                    <form
                        className="flex flex-col gap-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            void add();
                        }}
                    >
                        <TextField
                            id="label"
                            label="Bezeichnung"
                            hint="Zum Beispiel «Notebook Schule»"
                            value={label}
                            onChange={setLabel}
                            maxLength={40}
                            error={error ?? errors.label}
                        />
                        <Button
                            type="submit"
                            loading={busy}
                            icon={<KeyRound />}
                        >
                            Passkey einrichten
                        </Button>
                    </form>
                ) : null}
            </CardContent>
        </Card>
    );
}

function AppCard({ twoFactor, recoveryCodesLeft, mayChange, setup }: Props) {
    const form = useForm({ code: '' });

    return (
        <Card id="app">
            <CardHeader
                title="Authenticator-App"
                description="Zusätzlicher Code beim Anmelden mit Passwort"
                action={
                    <OnOffBadge
                        on={twoFactor}
                        labels={['Eingerichtet', 'Nicht eingerichtet']}
                    />
                }
            />
            <CardContent className="flex flex-col gap-4">
                {twoFactor ? (
                    <>
                        <p className="text-sm">
                            Noch {recoveryCodesLeft} Wiederherstellungscodes
                            übrig.
                        </p>
                        <DeleteButton
                            itemKind="Authenticator-App"
                            itemName="Zweiter Faktor"
                            consequence="Danach genügt beim Anmelden mit Passwort das Passwort allein."
                            disabled={!mayChange}
                            onDelete={() =>
                                router.delete('/konto/zweiter-faktor')
                            }
                        />
                    </>
                ) : setup ? (
                    <form
                        className="flex flex-col gap-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.put('/konto/zweiter-faktor');
                        }}
                    >
                        <ol className="list-decimal space-y-2 pl-5 text-sm">
                            <li>
                                In der App ein neues Konto mit diesem Schlüssel
                                anlegen, auf dem Handy direkt{' '}
                                <a
                                    href={setup.uri}
                                    className="underline underline-offset-4"
                                >
                                    in der App öffnen
                                </a>
                                .
                            </li>
                            <li>Den angezeigten Code hier eingeben.</li>
                        </ol>
                        <CopyField value={setup.secret} label="Schlüssel" />
                        <TextField
                            id="code"
                            label="Code"
                            inputMode="numeric"
                            autoComplete="one-time-code"
                            value={form.data.code}
                            onChange={(value) => form.setData('code', value)}
                            error={form.errors.code}
                            required
                        />
                        <Button type="submit" loading={form.processing}>
                            Bestätigen
                        </Button>
                    </form>
                ) : (
                    <Button
                        variant="outline"
                        icon={<Smartphone />}
                        disabled={!mayChange}
                        onClick={() => router.post('/konto/zweiter-faktor')}
                    >
                        Einrichten
                    </Button>
                )}
            </CardContent>
        </Card>
    );
}

function PasswordCard({ hasPassword, mayChange }: Props) {
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    if (!mayChange) {
        return null;
    }

    return (
        <Card>
            <CardHeader title="Passwort" />
            <CardContent>
                <form
                    className="flex flex-col gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.put('/konto/passwort', {
                            onSuccess: () => form.reset(),
                        });
                    }}
                >
                    {hasPassword ? (
                        <TextField
                            id="current_password"
                            type="password"
                            label="Bisheriges Passwort"
                            autoComplete="current-password"
                            value={form.data.current_password}
                            onChange={(value) =>
                                form.setData('current_password', value)
                            }
                            error={form.errors.current_password}
                            required
                        />
                    ) : null}
                    <TextField
                        id="password"
                        type="password"
                        label="Neues Passwort"
                        autoComplete="new-password"
                        value={form.data.password}
                        onChange={(value) => form.setData('password', value)}
                        error={form.errors.password}
                        required
                    />
                    <TextField
                        id="password_confirmation"
                        type="password"
                        label="Neues Passwort wiederholen"
                        autoComplete="new-password"
                        value={form.data.password_confirmation}
                        onChange={(value) =>
                            form.setData('password_confirmation', value)
                        }
                        required
                    />
                    <Button
                        type="submit"
                        variant="outline"
                        loading={form.processing}
                    >
                        Passwort ändern
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

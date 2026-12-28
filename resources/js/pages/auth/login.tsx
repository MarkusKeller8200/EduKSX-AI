import { router, useForm } from '@inertiajs/react';
import { Alert, Button, Separator } from '@eduksx/ui';
import { KeyRound, UserRound } from '@eduksx/ui/lucide';
import { useState } from 'react';
import { TextField } from '@/components/form';
import AuthLayout from '@/layouts/auth-layout';
import { sendJson } from '@/lib/api';
import { passkeyMessage, passkeysSupported, readPasskey } from '@/lib/passkey';

export default function Login({
    passkeys,
    ident,
    identFailed,
    demoAccounts,
    hasAccounts,
}: {
    passkeys: boolean;
    ident: boolean;
    identFailed: boolean;
    demoAccounts: { id: string; name: string; role: string }[];
    hasAccounts: boolean;
}) {
    const form = useForm({ email: '', password: '' });
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const passkey = async (): Promise<void> => {
        setError(null);
        setBusy(true);
        try {
            const response = await readPasskey(
                await sendJson('POST', '/anmelden/passkey/optionen'),
            );
            const { redirect } = await sendJson<{ redirect: string }>(
                'POST',
                '/anmelden/passkey',
                { response },
            );
            window.location.assign(redirect);
        } catch (reason) {
            setError(passkeyMessage(reason));
            setBusy(false);
        }
    };

    return (
        <AuthLayout title="Anmelden">
            {identFailed ? (
                <Alert variant="destructive" announce>
                    Die Anmeldung mit EduKSX-Ident hat nicht geklappt. Versuchen
                    Sie es nochmals oder melden Sie sich hier an.
                </Alert>
            ) : null}
            {error ? (
                <Alert variant="destructive" announce>
                    {error}
                </Alert>
            ) : null}
            {demoAccounts.length > 0 ? (
                <section
                    aria-labelledby="demo"
                    className="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <h2 id="demo" className="font-semibold">
                        Vorführung
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Wählen Sie ein erfundenes Konto, ein Passwort braucht es
                        nicht.
                    </p>
                    <ul className="flex flex-col gap-2">
                        {demoAccounts.map((account) => (
                            <li key={account.id}>
                                <Button
                                    variant="outline"
                                    className="w-full justify-start"
                                    icon={<UserRound />}
                                    onClick={() =>
                                        router.post(
                                            `/anmelden/demo/${account.id}`,
                                        )
                                    }
                                >
                                    {account.name} ({account.role})
                                </Button>
                            </li>
                        ))}
                    </ul>
                </section>
            ) : null}
            {!hasAccounts ? (
                <Alert variant="info" title="Noch kein Konto">
                    Der Betrieb legt das erste Konto der Administration auf dem
                    Server an: <code>php artisan ai:erster-admin E-MAIL</code>
                </Alert>
            ) : null}
            {passkeys && passkeysSupported() ? (
                <Button
                    size="lg"
                    icon={<KeyRound />}
                    loading={busy}
                    onClick={() => void passkey()}
                >
                    Mit Passkey anmelden
                </Button>
            ) : null}
            {ident ? (
                <a
                    href="/anmelden/extern/ident"
                    className="text-center text-sm underline underline-offset-4"
                >
                    Mit EduKSX-Ident anmelden
                </a>
            ) : null}
            <div className="flex items-center gap-3 text-sm text-muted-foreground">
                <Separator className="flex-1" />
                oder mit Passwort
                <Separator className="flex-1" />
            </div>
            <form
                noValidate
                className="flex flex-col gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post('/anmelden', {
                        onError: () => form.reset('password'),
                    });
                }}
            >
                <TextField
                    id="email"
                    type="email"
                    label="E-Mail"
                    autoComplete="username"
                    value={form.data.email}
                    onChange={(value) => form.setData('email', value)}
                    error={form.errors.email}
                    required
                />
                <TextField
                    id="password"
                    type="password"
                    label="Passwort"
                    autoComplete="current-password"
                    value={form.data.password}
                    onChange={(value) => form.setData('password', value)}
                    error={form.errors.password}
                    required
                />
                <Button
                    type="submit"
                    variant="secondary"
                    loading={form.processing}
                >
                    Anmelden
                </Button>
            </form>
            <p className="text-sm text-muted-foreground">
                Passwort vergessen? Die Administration Ihrer Schule gibt Ihnen
                einen neuen Link.
            </p>
        </AuthLayout>
    );
}

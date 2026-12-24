import { Link, useForm } from '@inertiajs/react';
import { Button } from '@eduksx/ui';
import { TextField } from '@/components/form';
import AuthLayout from '@/layouts/auth-layout';

export default function Code() {
    const form = useForm({ code: '' });

    return (
        <AuthLayout title="Code eingeben">
            <form
                noValidate
                className="flex flex-col gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post('/anmelden/code', {
                        onError: () => form.reset(),
                    });
                }}
            >
                <TextField
                    id="code"
                    label="Code"
                    autoComplete="one-time-code"
                    hint="Sechs Ziffern aus der Authenticator-App oder ein Wiederherstellungscode"
                    value={form.data.code}
                    onChange={(value) => form.setData('code', value)}
                    error={form.errors.code}
                    required
                />
                <Button type="submit" loading={form.processing}>
                    Weiter
                </Button>
            </form>
            <Link
                href="/anmelden"
                className="text-sm underline underline-offset-4"
            >
                Zurück zur Anmeldung
            </Link>
        </AuthLayout>
    );
}

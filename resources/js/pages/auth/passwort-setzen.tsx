import { useForm } from '@inertiajs/react';
import { Button } from '@eduksx/ui';
import { TextField } from '@/components/form';
import AuthLayout from '@/layouts/auth-layout';

export default function SetPassword({
    email,
    action,
    minLength,
}: {
    email: string;
    action: string;
    minLength: number;
}) {
    const form = useForm({ password: '', password_confirmation: '' });

    return (
        <AuthLayout title="Passwort setzen">
            <p className="text-sm">
                Konto: <strong>{email}</strong>
            </p>
            <form
                noValidate
                className="flex flex-col gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(action);
                }}
            >
                <input
                    type="text"
                    name="username"
                    autoComplete="username"
                    value={email}
                    readOnly
                    hidden
                />
                <TextField
                    id="password"
                    type="password"
                    label="Neues Passwort"
                    autoComplete="new-password"
                    hint={`Mindestens ${minLength} Zeichen, zum Beispiel vier zufällige Wörter`}
                    value={form.data.password}
                    onChange={(value) => form.setData('password', value)}
                    error={form.errors.password}
                    required
                />
                <TextField
                    id="password_confirmation"
                    type="password"
                    label="Passwort wiederholen"
                    autoComplete="new-password"
                    value={form.data.password_confirmation}
                    onChange={(value) =>
                        form.setData('password_confirmation', value)
                    }
                    required
                />
                <Button type="submit" loading={form.processing}>
                    Passwort setzen
                </Button>
            </form>
        </AuthLayout>
    );
}

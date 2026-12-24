import { router } from '@inertiajs/react';
import {
    Button,
    Checkbox,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useState } from 'react';
import Page from '@/components/page';
import { count } from '@/lib/labels';

type Role = {
    id: string;
    name: string;
    description: string | null;
    fixed: boolean;
    assignable: boolean;
    permissions: string[];
    users: number;
    lock_version: number;
};

/** Rechtematrix: je Spalte eine Rolle, gespeichert wird je Rolle. */
export default function Roles({
    roles,
    abilities,
}: {
    roles: Role[];
    abilities: { key: string; label: string; fixed: boolean }[];
}) {
    const initial = Object.fromEntries(
        roles.map((role) => [role.id, role.permissions]),
    );
    const [rights, setRights] = useState<Record<string, string[]>>(initial);
    const [saving, setSaving] = useState<string | null>(null);
    const changed = (role: Role): boolean =>
        [...rights[role.id]].sort().join() !==
        [...role.permissions].sort().join();

    const save = (role: Role): void =>
        router.put(
            `/admin/rollen/${role.id}`,
            { permissions: rights[role.id], lock_version: role.lock_version },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setSaving(role.id),
                onFinish: () => setSaving(null),
            },
        );

    return (
        <Page
            title="Rollen und Rechte"
            description="Die Administration hat immer alle Rechte, ausser Konten einzuschränken: Das macht nur die Rolle «Datenschutz». «Lernende» ist vorbereitet, aber noch nicht zuweisbar."
        >
            <Table scrollLabel="Rechte je Rolle">
                <TableHeader>
                    <TableRow>
                        <TableHead>Recht</TableHead>
                        {roles.map((role) => (
                            <TableHead key={role.id}>
                                {role.name}
                                <span className="block text-xs font-normal text-muted-foreground">
                                    {role.assignable
                                        ? count(role.users, 'Konto', 'Konten')
                                        : 'nicht zuweisbar'}
                                </span>
                            </TableHead>
                        ))}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {abilities.map((ability) => (
                        <TableRow key={ability.key}>
                            <TableHead scope="row">{ability.label}</TableHead>
                            {roles.map((role) => {
                                const on = rights[role.id].includes(
                                    ability.key,
                                );

                                return (
                                    <TableCell key={role.id}>
                                        <Checkbox
                                            label={
                                                <span className="sr-only">
                                                    {role.name}: {ability.label}
                                                </span>
                                            }
                                            checked={on}
                                            disabled={
                                                role.fixed || ability.fixed
                                            }
                                            onChange={() =>
                                                setRights((all) => ({
                                                    ...all,
                                                    [role.id]: on
                                                        ? all[role.id].filter(
                                                              (key) =>
                                                                  key !==
                                                                  ability.key,
                                                          )
                                                        : [
                                                              ...all[role.id],
                                                              ability.key,
                                                          ],
                                                }))
                                            }
                                        />
                                    </TableCell>
                                );
                            })}
                        </TableRow>
                    ))}
                    <TableRow>
                        <TableCell />
                        {roles.map((role) => (
                            <TableCell key={role.id}>
                                {role.fixed ? (
                                    <span className="text-xs text-muted-foreground">
                                        fest
                                    </span>
                                ) : (
                                    <Button
                                        size="sm"
                                        variant={
                                            changed(role)
                                                ? 'default'
                                                : 'outline'
                                        }
                                        disabled={!changed(role)}
                                        loading={saving === role.id}
                                        aria-label={`Rechte der Rolle «${role.name}» speichern`}
                                        onClick={() => save(role)}
                                    >
                                        Speichern
                                    </Button>
                                )}
                            </TableCell>
                        ))}
                    </TableRow>
                </TableBody>
            </Table>
        </Page>
    );
}

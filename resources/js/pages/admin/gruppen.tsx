import { router, useForm } from '@inertiajs/react';
import {
    Button,
    DeleteButton,
    Dialog,
    EmptyState,
    MultiSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Pencil, Plus, Users } from '@eduksx/ui/lucide';
import { useState } from 'react';
import { TextField, toOptions } from '@/components/form';
import Page from '@/components/page';
import type { Option } from '@/types/shared';

type Group = Option & {
    description: string | null;
    member_ids: string[];
    lock_version: number;
};

export default function Groups({
    groups,
    users,
}: {
    groups: Group[];
    users: Option[];
}) {
    const [editing, setEditing] = useState<Group | 'new' | null>(null);
    const create = (
        <Button icon={<Plus />} onClick={() => setEditing('new')}>
            Neue Gruppe
        </Button>
    );

    return (
        <Page
            title="Gruppen"
            description="Für Freigaben von Assistenten und Sammlungen"
            actions={groups.length > 0 ? create : null}
        >
            {groups.length === 0 ? (
                <EmptyState
                    icon={<Users />}
                    title="Noch keine Gruppen"
                    action={create}
                />
            ) : (
                <Table scrollLabel="Gruppen">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Gruppe</TableHead>
                            <TableHead numeric>Mitglieder</TableHead>
                            <TableHead>
                                <span className="sr-only">Aktionen</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {groups.map((group) => (
                            <TableRow key={group.id}>
                                <TableCell>
                                    <span className="font-medium">
                                        {group.name}
                                    </span>
                                    <span className="block text-xs text-muted-foreground">
                                        {group.description}
                                    </span>
                                </TableCell>
                                <TableCell numeric>
                                    {group.member_ids.length}
                                </TableCell>
                                <TableCell>
                                    <div className="flex justify-end gap-2">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            icon={<Pencil />}
                                            aria-label={`Gruppe «${group.name}» bearbeiten`}
                                            onClick={() => setEditing(group)}
                                        >
                                            Bearbeiten
                                        </Button>
                                        <DeleteButton
                                            iconOnly
                                            itemKind="Gruppe"
                                            itemName={group.name}
                                            consequence="Freigaben an diese Gruppe gelten danach nicht mehr."
                                            onDelete={() =>
                                                router.delete(
                                                    `/admin/gruppen/${group.id}`,
                                                )
                                            }
                                        />
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
            {editing ? (
                <GroupDialog
                    key={editing === 'new' ? 'new' : editing.id}
                    group={editing === 'new' ? null : editing}
                    users={users}
                    onClose={() => setEditing(null)}
                />
            ) : null}
        </Page>
    );
}

function GroupDialog({
    group,
    users,
    onClose,
}: {
    group: Group | null;
    users: Option[];
    onClose: () => void;
}) {
    const form = useForm({
        name: group?.name ?? '',
        description: group?.description ?? '',
        member_ids: group?.member_ids ?? [],
        lock_version: group?.lock_version ?? 1,
    });

    return (
        <Dialog
            open
            onOpenChange={(open) => !open && onClose()}
            title={group ? 'Gruppe bearbeiten' : 'Neue Gruppe'}
            footer={
                <Button type="submit" form="gruppe" loading={form.processing}>
                    Speichern
                </Button>
            }
        >
            <form
                id="gruppe"
                noValidate
                className="flex min-h-72 flex-col gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    const options = { onSuccess: onClose };
                    if (group) {
                        form.put(`/admin/gruppen/${group.id}`, options);
                    } else {
                        form.post('/admin/gruppen', options);
                    }
                }}
            >
                <TextField
                    id="name"
                    label="Name"
                    value={form.data.name}
                    onChange={(v) => form.setData('name', v)}
                    error={form.errors.name}
                    required
                />
                <TextField
                    id="description"
                    label="Beschreibung"
                    value={form.data.description}
                    onChange={(v) => form.setData('description', v)}
                    error={form.errors.description}
                />
                <MultiSelect
                    label="Mitglieder"
                    placeholder="Person suchen"
                    options={toOptions(users)}
                    value={form.data.member_ids}
                    onChange={(v) => form.setData('member_ids', v)}
                />
            </form>
        </Dialog>
    );
}

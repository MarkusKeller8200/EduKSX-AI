import { Link, router } from '@inertiajs/react';
import {
    Pagination,
    SearchField,
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Ban, CircleCheck, Clock, Plus } from '@eduksx/ui/lucide';
import { useState } from 'react';
import { StatusBadge } from '@/components/badges';
import Page, { LinkButton } from '@/components/page';
import { count, formatDate } from '@/lib/labels';

type User = {
    id: string;
    name: string;
    email: string;
    role: string;
    groups: string[];
    blocked: boolean;
    last_active_on: string | null;
    pending: boolean;
};

export default function Users({
    users,
    search,
}: {
    users: {
        data: User[];
        current_page: number;
        last_page: number;
        total: number;
    };
    search: string;
}) {
    const [query, setQuery] = useState(search);
    const go = (params: { q?: string; page?: number }): void =>
        router.get(
            '/admin/benutzer',
            { ...(query ? { q: query } : {}), ...params },
            { preserveState: true, replace: true },
        );

    return (
        <Page
            title="Benutzer"
            description={count(users.total, 'Konto', 'Konten')}
            actions={
                <LinkButton
                    href="/admin/benutzer/neu"
                    icon={<Plus aria-hidden className="size-4" />}
                >
                    Neues Konto
                </LinkButton>
            }
        >
            <form
                role="search"
                className="max-w-md"
                onSubmit={(event) => {
                    event.preventDefault();
                    go({ page: 1 });
                }}
            >
                <SearchField
                    value={query}
                    onValueChange={(value) => {
                        setQuery(value);
                        if (value === '') {
                            router.get('/admin/benutzer');
                        }
                    }}
                    aria-label="Benutzer suchen"
                    placeholder="Name oder E-Mail, dann Enter"
                />
            </form>
            <Table scrollLabel="Benutzer">
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>Rolle</TableHead>
                        <TableHead>Gruppen</TableHead>
                        <TableHead>Zustand</TableHead>
                        <TableHead>Zuletzt aktiv</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {users.data.length === 0 ? (
                        <TableEmpty colSpan={5}>Nichts gefunden.</TableEmpty>
                    ) : null}
                    {users.data.map((user) => (
                        <TableRow key={user.id}>
                            <TableCell>
                                <Link
                                    href={`/admin/benutzer/${user.id}`}
                                    className="font-medium underline underline-offset-4"
                                >
                                    {user.name}
                                </Link>
                                <span className="block text-xs text-muted-foreground">
                                    {user.email}
                                </span>
                            </TableCell>
                            <TableCell>{user.role}</TableCell>
                            <TableCell>
                                {user.groups.join(', ') || '–'}
                            </TableCell>
                            <TableCell>
                                {user.blocked ? (
                                    <StatusBadge
                                        icon={Ban}
                                        variant="destructive"
                                    >
                                        Gesperrt
                                    </StatusBadge>
                                ) : user.pending ? (
                                    <StatusBadge icon={Clock} variant="warning">
                                        Passwort noch nicht gesetzt
                                    </StatusBadge>
                                ) : (
                                    <StatusBadge
                                        icon={CircleCheck}
                                        variant="success"
                                    >
                                        Aktiv
                                    </StatusBadge>
                                )}
                            </TableCell>
                            <TableCell>
                                {user.last_active_on
                                    ? formatDate(user.last_active_on)
                                    : '–'}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <Pagination
                page={users.current_page}
                pageCount={users.last_page}
                onPageChange={(page) => go({ page })}
            />
        </Page>
    );
}

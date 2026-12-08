import { Head, Link, router } from '@inertiajs/react';
import { toast } from 'sonner';
import CompanyController from '@/actions/App/Http/Controllers/Platform/CompanyController';
import UserController from '@/actions/App/Http/Controllers/Platform/UserController';
import Heading from '@/components/heading';
import { Pagination } from '@/components/pagination';
import type { Paginated } from '@/components/pagination';
import { SearchForm } from '@/components/search-form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { firstError, formatDate } from '@/lib/format';
import { index as usersIndex } from '@/routes/platform/users';

type UserRow = {
    id: number;
    name: string;
    email: string;
    email_verified: boolean;
    is_superadmin: boolean;
    is_self: boolean;
    created_at: string | null;
    memberships: {
        company_id: number;
        company: string;
        role: string;
        is_active: boolean;
    }[];
};

type Props = {
    users: Paginated<UserRow>;
    filters: { q: string };
};

export default function Users({ users, filters }: Props) {
    const toggleSuperadmin = (user: UserRow) => {
        const message = user.is_superadmin
            ? `Odvzamem ${user.name} vlogo superadmina?`
            : `${user.name} bo imel(a) dostop do vseh podjetij in administracije platforme. Nadaljujem?`;

        if (confirm(message)) {
            router.patch(
                UserController.update(user.id).url,
                { is_superadmin: !user.is_superadmin },
                {
                    preserveScroll: true,
                    onError: (errors) => toast.error(firstError(errors)),
                },
            );
        }
    };

    return (
        <>
            <Head title="Uporabniki" />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title="Uporabniki"
                    description="Vsi računi na platformi in njihova članstva v podjetjih."
                />

                <SearchForm
                    url={usersIndex().url}
                    value={filters.q}
                    placeholder="Ime ali e-naslov"
                />

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Uporabnik</TableHead>
                            <TableHead>Podjetja</TableHead>
                            <TableHead>Registriran</TableHead>
                            <TableHead className="text-right">
                                Superadmin
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {users.data.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={4}
                                    className="py-6 text-center text-muted-foreground"
                                >
                                    Ni uporabnikov.
                                </TableCell>
                            </TableRow>
                        )}
                        {users.data.map((user) => (
                            <TableRow key={user.id}>
                                <TableCell>
                                    <div className="font-medium">
                                        {user.name}
                                        {user.is_self && (
                                            <span className="ml-1 font-normal text-muted-foreground">
                                                (vi)
                                            </span>
                                        )}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {user.email}
                                        {!user.email_verified &&
                                            ' · nepotrjen e-naslov'}
                                    </div>
                                </TableCell>
                                <TableCell className="whitespace-normal">
                                    <div className="flex flex-wrap gap-1">
                                        {user.memberships.map((m) => (
                                            <Link
                                                key={m.company_id}
                                                href={CompanyController.edit(
                                                    m.company_id,
                                                )}
                                            >
                                                <Badge
                                                    variant={
                                                        m.is_active
                                                            ? 'secondary'
                                                            : 'outline'
                                                    }
                                                    className={
                                                        m.is_active
                                                            ? ''
                                                            : 'line-through'
                                                    }
                                                >
                                                    {m.company} · {m.role}
                                                </Badge>
                                            </Link>
                                        ))}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    {formatDate(user.created_at)}
                                </TableCell>
                                <TableCell className="text-right">
                                    {user.is_self ? (
                                        <Badge>Superadmin</Badge>
                                    ) : (
                                        <Button
                                            variant={
                                                user.is_superadmin
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            size="sm"
                                            onClick={() =>
                                                toggleSuperadmin(user)
                                            }
                                        >
                                            {user.is_superadmin ? 'Da' : 'Ne'}
                                        </Button>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>

                <Pagination page={users} />
            </div>
        </>
    );
}

Users.layout = {
    breadcrumbs: [{ title: 'Uporabniki', href: usersIndex() }],
};

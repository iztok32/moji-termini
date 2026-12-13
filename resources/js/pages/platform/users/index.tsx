import { Head, Link, router } from '@inertiajs/react';
import { Eye, Search, X } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import CompanyController from '@/actions/App/Http/Controllers/Platform/CompanyController';
import UserController from '@/actions/App/Http/Controllers/Platform/UserController';
import Heading from '@/components/heading';
import { Pagination } from '@/components/pagination';
import type { Paginated } from '@/components/pagination';
import { selectClass } from '@/components/offer/form';
import { SortableHead } from '@/components/sortable-head';
import type { SortState } from '@/components/sortable-head';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { firstError, formatDate } from '@/lib/format';
import { impersonate } from '@/lib/impersonate';
import { index as usersIndex } from '@/routes/platform/users';
import { plural } from '@/lib/dates';
import { t, lt, useLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type UserRow = {
    id: number;
    name: string;
    email: string;
    email_verified: boolean;
    is_superadmin: boolean;
    is_self: boolean;
    created_at: string | null;
    locale: string | null;
    bookings_count: number;
    memberships: {
        company_id: number;
        company: string;
        role: string;
        is_active: boolean;
    }[];
};

type Filters = {
    q: string;
    company: string;
    membership: string;
    superadmin: string;
    verified: string;
    locale: string;
    from: string;
    to: string;
};

type Props = {
    users: Paginated<UserRow>;
    filters: Filters & SortState;
    companies: { value: string; label: string }[];
};

const EMPTY: Filters = {
    q: '',
    company: '',
    membership: '',
    superadmin: '',
    verified: '',
    locale: '',
    from: '',
    to: '',
};

export default function Users({ users, filters, companies }: Props) {
    const { locales } = useLocale();
    const [values, setValues] = useState<Filters>({
        q: filters.q,
        company: filters.company,
        membership: filters.membership,
        superadmin: filters.superadmin,
        verified: filters.verified,
        locale: filters.locale,
        from: filters.from,
        to: filters.to,
    });
    const sort: SortState = { sort: filters.sort, dir: filters.dir };

    // Prazni parametri in privzeto razvrščanje se ne zapišejo v naslov
    const apply = (next: Filters, nextSort: SortState = sort) => {
        const query: Record<string, string> = Object.fromEntries(
            Object.entries(next).filter(([, v]) => v !== ''),
        );
        if (nextSort.sort !== 'name' || nextSort.dir !== 'asc') {
            query.sort = nextSort.sort;
            query.dir = nextSort.dir;
        }
        router.get(usersIndex.url(), query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const change = (key: keyof Filters, value: string) => {
        const next = { ...values, [key]: value };
        setValues(next);

        if (key !== 'q') {
            apply(next);
        }
    };

    const filtered = Object.values(values).some((v) => v !== '');
    const onSort = (next: SortState) => apply(values, next);

    const toggleSuperadmin = (user: UserRow) => {
        const message = user.is_superadmin
            ? t('Odvzamem :name vlogo superadmina?', { name: user.name })
            : t(
                  ':name bo imel(a) dostop do vseh podjetij in administracije platforme. Nadaljujem?',
                  { name: user.name },
              );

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
            <Head title={t('Uporabniki')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('Uporabniki')}
                    description={t(
                        'Vsi računi na platformi in njihova članstva v podjetjih.',
                    )}
                />

                <form
                    onSubmit={(e: FormEvent) => {
                        e.preventDefault();
                        apply(values);
                    }}
                    className="flex flex-wrap items-end gap-2"
                >
                    <div className="relative min-w-56 flex-1">
                        <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                        <Input
                            type="search"
                            className="pl-9"
                            placeholder={t('Ime ali e-naslov')}
                            value={values.q}
                            onChange={(e) => change('q', e.target.value)}
                        />
                    </div>
                    <select
                        className={cn(selectClass, 'w-auto max-w-56')}
                        value={values.company}
                        onChange={(e) => change('company', e.target.value)}
                        aria-label={t('Podjetje')}
                    >
                        <option value="">{t('Vsa podjetja')}</option>
                        {companies.map((c) => (
                            <option key={c.value} value={c.value}>
                                {c.label}
                            </option>
                        ))}
                    </select>
                    <select
                        className={cn(selectClass, 'w-auto')}
                        value={values.membership}
                        onChange={(e) => change('membership', e.target.value)}
                        aria-label={t('Članstvo')}
                    >
                        <option value="">{t('Vsi uporabniki')}</option>
                        <option value="any">{t('Člani podjetij')}</option>
                        <option value="owner">{t('Lastniki')}</option>
                        <option value="staff">
                            {t('Zaposleni (brez lastnikov)')}
                        </option>
                        <option value="none">
                            {t('Brez podjetja (samo stranke)')}
                        </option>
                    </select>
                    <select
                        className={cn(selectClass, 'w-auto')}
                        value={values.superadmin}
                        onChange={(e) => change('superadmin', e.target.value)}
                        aria-label={t('Superadmin')}
                    >
                        <option value="">{t('Superadmini in ostali')}</option>
                        <option value="yes">{t('Samo superadmini')}</option>
                        <option value="no">{t('Brez superadminov')}</option>
                    </select>
                    <select
                        className={cn(selectClass, 'w-auto')}
                        value={values.verified}
                        onChange={(e) => change('verified', e.target.value)}
                        aria-label={t('E-naslov')}
                    >
                        <option value="">
                            {t('Potrjen in nepotrjen e-naslov')}
                        </option>
                        <option value="yes">{t('Potrjen e-naslov')}</option>
                        <option value="no">{t('Nepotrjen e-naslov')}</option>
                    </select>
                    <select
                        className={cn(selectClass, 'w-auto')}
                        value={values.locale}
                        onChange={(e) => change('locale', e.target.value)}
                        aria-label={t('Jezik')}
                    >
                        <option value="">{t('Vsi jeziki')}</option>
                        {Object.entries(locales).map(([code, name]) => (
                            <option key={code} value={code}>
                                {name}
                            </option>
                        ))}
                    </select>
                    <div className="flex items-center gap-1 text-sm text-muted-foreground">
                        {t('Registriran')}
                        <Input
                            type="date"
                            className="w-auto"
                            value={values.from}
                            max={values.to || undefined}
                            onChange={(e) => change('from', e.target.value)}
                            aria-label={t('Registriran od')}
                        />
                        –
                        <Input
                            type="date"
                            className="w-auto"
                            value={values.to}
                            min={values.from || undefined}
                            onChange={(e) => change('to', e.target.value)}
                            aria-label={t('Registriran do')}
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        {t('Išči')}
                    </Button>
                    {filtered && (
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => {
                                setValues(EMPTY);
                                apply(EMPTY);
                            }}
                        >
                            <X />
                            {t('Počisti')}
                        </Button>
                    )}
                </form>

                <p className="-mt-3 text-sm text-muted-foreground">
                    {plural(
                        users.total,
                        'uporabnik|uporabnika|uporabniki|uporabnikov',
                    )}
                </p>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <SortableHead
                                column="name"
                                state={sort}
                                onSort={onSort}
                            >
                                {t('Uporabnik')}
                            </SortableHead>
                            <SortableHead
                                column="companies"
                                state={sort}
                                onSort={onSort}
                                numeric
                            >
                                {t('Podjetja')}
                            </SortableHead>
                            <SortableHead
                                column="bookings"
                                state={sort}
                                onSort={onSort}
                                numeric
                            >
                                {t('Rezervacije')}
                            </SortableHead>
                            <TableHead>{t('Jezik')}</TableHead>
                            <SortableHead
                                column="created"
                                state={sort}
                                onSort={onSort}
                                numeric
                            >
                                {t('Registriran')}
                            </SortableHead>
                            <TableHead className="text-right">
                                {t('Superadmin')}
                            </TableHead>
                            <TableHead className="w-12">
                                <span className="sr-only">
                                    {t('Prevzemi pogled')}
                                </span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {users.data.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={7}
                                    className="py-6 text-center text-muted-foreground"
                                >
                                    {t('Ni uporabnikov.')}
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
                                                {t('(vi)')}
                                            </span>
                                        )}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {user.email}
                                        {!user.email_verified &&
                                            t(' · nepotrjen e-naslov')}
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
                                <TableCell className="tabular-nums">
                                    {user.bookings_count}
                                </TableCell>
                                <TableCell className="text-muted-foreground uppercase">
                                    {user.locale ?? '–'}
                                </TableCell>
                                <TableCell>
                                    {formatDate(user.created_at)}
                                </TableCell>
                                <TableCell className="text-right">
                                    {user.is_self ? (
                                        <Badge>{t('Superadmin')}</Badge>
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
                                            {user.is_superadmin
                                                ? t('Da')
                                                : t('Ne')}
                                        </Button>
                                    )}
                                </TableCell>
                                <TableCell className="text-right">
                                    {!user.is_superadmin && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            title={t('Prevzemi pogled')}
                                            aria-label={t(
                                                'Prevzemi pogled: :name',
                                                { name: user.name },
                                            )}
                                            onClick={() => impersonate(user)}
                                        >
                                            <Eye />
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
    breadcrumbs: [{ title: lt('Uporabniki'), href: usersIndex() }],
};

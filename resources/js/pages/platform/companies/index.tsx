import { Head, Link, router, useForm } from '@inertiajs/react';
import { Plus, Search, X } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import CompanyController from '@/actions/App/Http/Controllers/Platform/CompanyController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import type { Paginated } from '@/components/pagination';
import { selectClass } from '@/components/offer/form';
import CompanyImpersonateMenu from '@/components/platform/company-impersonate-menu';
import { SortableHead } from '@/components/sortable-head';
import type { SortState } from '@/components/sortable-head';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate, slugify } from '@/lib/format';
import { index as companiesIndex } from '@/routes/platform/companies';
import type { PlanOption } from '@/types';
import { plural } from '@/lib/dates';
import { t, lt } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type CompanyRow = {
    id: number;
    name: string;
    slug: string;
    plan: string;
    is_active: boolean;
    members_count: number;
    offers_count: number;
    bookings_count: number;
    owners: string[];
    created_at: string | null;
};

type Filters = {
    q: string;
    plan: string;
    status: string;
    owner: string;
    from: string;
    to: string;
};

type Props = {
    companies: Paginated<CompanyRow>;
    filters: Filters & SortState;
    plans: PlanOption[];
};

const EMPTY: Filters = {
    q: '',
    plan: '',
    status: '',
    owner: '',
    from: '',
    to: '',
};

export default function Companies({ companies, filters, plans }: Props) {
    const planLabel = (value: string) =>
        plans.find((plan) => plan.value === value)?.label ?? value;

    const [values, setValues] = useState<Filters>({
        q: filters.q,
        plan: filters.plan,
        status: filters.status,
        owner: filters.owner,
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
        router.get(companiesIndex.url(), query, {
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

    const reset = () => {
        setValues(EMPTY);
        apply(EMPTY);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        apply(values);
    };

    return (
        <>
            <Head title={t('Podjetja')} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={t('Podjetja')}
                        description={t(
                            'Vsa podjetja na platformi, njihovi paketi in lastniki.',
                        )}
                    />
                    <CreateCompanyDialog plans={plans} />
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-wrap items-end gap-2"
                >
                    <div className="relative min-w-56 flex-1">
                        <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                        <Input
                            type="search"
                            className="pl-9"
                            placeholder={t(
                                'Ime, naslov, lastnik ali član podjetja',
                            )}
                            value={values.q}
                            onChange={(e) => change('q', e.target.value)}
                        />
                    </div>
                    <select
                        className={cn(selectClass, 'w-auto')}
                        value={values.plan}
                        onChange={(e) => change('plan', e.target.value)}
                        aria-label={t('Paket')}
                    >
                        <option value="">{t('Vsi paketi')}</option>
                        {plans.map((plan) => (
                            <option key={plan.value} value={plan.value}>
                                {plan.label}
                            </option>
                        ))}
                    </select>
                    <select
                        className={cn(selectClass, 'w-auto')}
                        value={values.status}
                        onChange={(e) => change('status', e.target.value)}
                        aria-label={t('Stanje')}
                    >
                        <option value="">{t('Aktivna in neaktivna')}</option>
                        <option value="active">{t('Samo aktivna')}</option>
                        <option value="inactive">{t('Samo neaktivna')}</option>
                    </select>
                    <select
                        className={cn(selectClass, 'w-auto')}
                        value={values.owner}
                        onChange={(e) => change('owner', e.target.value)}
                        aria-label={t('Lastnik')}
                    >
                        <option value="">{t('Z lastnikom ali brez')}</option>
                        <option value="with">{t('Z lastnikom')}</option>
                        <option value="without">
                            {t('Brez lastnika (čaka na vabilo)')}
                        </option>
                    </select>
                    <div className="flex items-center gap-1 text-sm text-muted-foreground">
                        {t('Ustvarjeno')}
                        <Input
                            type="date"
                            className="w-auto"
                            value={values.from}
                            max={values.to || undefined}
                            onChange={(e) => change('from', e.target.value)}
                            aria-label={t('Ustvarjeno od')}
                        />
                        –
                        <Input
                            type="date"
                            className="w-auto"
                            value={values.to}
                            min={values.from || undefined}
                            onChange={(e) => change('to', e.target.value)}
                            aria-label={t('Ustvarjeno do')}
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        {t('Išči')}
                    </Button>
                    {filtered && (
                        <Button type="button" variant="ghost" onClick={reset}>
                            <X />
                            {t('Počisti')}
                        </Button>
                    )}
                </form>

                <p className="-mt-3 text-sm text-muted-foreground">
                    {plural(
                        companies.total,
                        'podjetje|podjetji|podjetja|podjetij',
                    )}
                </p>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <SortableHead
                                column="name"
                                state={sort}
                                onSort={(next) => apply(values, next)}
                            >
                                {t('Podjetje')}
                            </SortableHead>
                            <SortableHead
                                column="plan"
                                state={sort}
                                onSort={(next) => apply(values, next)}
                            >
                                {t('Paket')}
                            </SortableHead>
                            <TableHead>{t('Lastnik')}</TableHead>
                            <SortableHead
                                column="members"
                                state={sort}
                                onSort={(next) => apply(values, next)}
                                numeric
                            >
                                {t('Zaposleni')}
                            </SortableHead>
                            <SortableHead
                                column="offers"
                                state={sort}
                                onSort={(next) => apply(values, next)}
                                numeric
                            >
                                {t('Ponudbe')}
                            </SortableHead>
                            <SortableHead
                                column="bookings"
                                state={sort}
                                onSort={(next) => apply(values, next)}
                                numeric
                            >
                                {t('Rezervacije')}
                            </SortableHead>
                            <TableHead>{t('Stanje')}</TableHead>
                            <SortableHead
                                column="created"
                                state={sort}
                                onSort={(next) => apply(values, next)}
                                numeric
                            >
                                {t('Ustvarjeno')}
                            </SortableHead>
                            <TableHead className="w-12">
                                <span className="sr-only">
                                    {t('Prevzemi pogled')}
                                </span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {companies.data.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={9}
                                    className="py-6 text-center text-muted-foreground"
                                >
                                    {t('Ni podjetij.')}
                                </TableCell>
                            </TableRow>
                        )}
                        {companies.data.map((company) => (
                            <TableRow key={company.id}>
                                <TableCell>
                                    <Link
                                        href={CompanyController.edit(
                                            company.id,
                                        )}
                                        className="font-medium hover:underline"
                                    >
                                        {company.name}
                                    </Link>
                                    <div className="text-xs text-muted-foreground">
                                        /{company.slug}
                                    </div>
                                </TableCell>
                                <TableCell>{planLabel(company.plan)}</TableCell>
                                <TableCell>
                                    {company.owners.length > 0 ? (
                                        company.owners.join(', ')
                                    ) : (
                                        <span className="text-muted-foreground">
                                            {t('čaka na vabilo')}
                                        </span>
                                    )}
                                </TableCell>
                                <TableCell className="tabular-nums">
                                    {company.members_count}
                                </TableCell>
                                <TableCell className="tabular-nums">
                                    {company.offers_count}
                                </TableCell>
                                <TableCell className="tabular-nums">
                                    {company.bookings_count}
                                </TableCell>
                                <TableCell>
                                    {company.is_active ? (
                                        <Badge variant="secondary">
                                            {t('Aktivno')}
                                        </Badge>
                                    ) : (
                                        <Badge variant="outline">
                                            {t('Neaktivno')}
                                        </Badge>
                                    )}
                                </TableCell>
                                <TableCell>
                                    {formatDate(company.created_at)}
                                </TableCell>
                                <TableCell className="text-right">
                                    <CompanyImpersonateMenu
                                        companyId={company.id}
                                        companyName={company.name}
                                    />
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>

                <Pagination page={companies} />
            </div>
        </>
    );
}

function CreateCompanyDialog({ plans }: { plans: PlanOption[] }) {
    const [open, setOpen] = useState(false);
    const [slugTouched, setSlugTouched] = useState(false);
    const form = useForm({
        name: '',
        slug: '',
        plan: plans[0]?.value ?? '',
        owner_email: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.submit(CompanyController.store(), {
            onSuccess: () => {
                setOpen(false);
                form.reset();
                setSlugTouched(false);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button>
                    <Plus />
                    {t('Novo podjetje')}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('Novo podjetje')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'Če lastnik še nima računa, mu pošljemo vabilo na e-naslov.',
                        )}
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-2">
                        <Label htmlFor="name">{t('Ime podjetja')}</Label>
                        <Input
                            id="name"
                            value={form.data.name}
                            onChange={(e) => {
                                form.setData((data) => ({
                                    ...data,
                                    name: e.target.value,
                                    slug: slugTouched
                                        ? data.slug
                                        : slugify(e.target.value),
                                }));
                            }}
                            required
                            autoFocus
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="slug">{t('Naslov')}</Label>
                        <div className="flex items-center gap-1 text-sm text-muted-foreground">
                            moji-termini.si/
                            <Input
                                id="slug"
                                value={form.data.slug}
                                onChange={(e) => {
                                    setSlugTouched(true);
                                    form.setData('slug', e.target.value);
                                }}
                                required
                            />
                        </div>
                        <InputError message={form.errors.slug} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="plan">{t('Paket')}</Label>
                        <Select
                            value={form.data.plan}
                            onValueChange={(value) =>
                                form.setData('plan', value)
                            }
                        >
                            <SelectTrigger id="plan">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {plans.map((plan) => (
                                    <SelectItem
                                        key={plan.value}
                                        value={plan.value}
                                    >
                                        {plan.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.plan} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="owner_email">
                            {t('E-naslov lastnika')}
                        </Label>
                        <Input
                            id="owner_email"
                            type="email"
                            value={form.data.owner_email}
                            onChange={(e) =>
                                form.setData('owner_email', e.target.value)
                            }
                            required
                        />
                        <InputError message={form.errors.owner_email} />
                    </div>
                    <DialogFooter>
                        <Button disabled={form.processing}>
                            {form.processing && <Spinner />}
                            {t('Ustvari podjetje')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

Companies.layout = {
    breadcrumbs: [{ title: lt('Podjetja'), href: companiesIndex() }],
};

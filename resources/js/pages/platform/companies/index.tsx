import { Head, Link, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import CompanyController from '@/actions/App/Http/Controllers/Platform/CompanyController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import type { Paginated } from '@/components/pagination';
import { SearchForm } from '@/components/search-form';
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
import { t, lt } from '@/lib/i18n';

type CompanyRow = {
    id: number;
    name: string;
    slug: string;
    plan: string;
    is_active: boolean;
    members_count: number;
    owners: string[];
    created_at: string | null;
};

type Props = {
    companies: Paginated<CompanyRow>;
    filters: { q: string };
    plans: PlanOption[];
};

export default function Companies({ companies, filters, plans }: Props) {
    const planLabel = (value: string) =>
        plans.find((plan) => plan.value === value)?.label ?? value;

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

                <SearchForm
                    url={companiesIndex().url}
                    value={filters.q}
                    placeholder={t('Ime ali naslov podjetja')}
                />

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('Podjetje')}</TableHead>
                            <TableHead>{t('Paket')}</TableHead>
                            <TableHead>{t('Lastnik')}</TableHead>
                            <TableHead>{t('Zaposleni')}</TableHead>
                            <TableHead>{t('Stanje')}</TableHead>
                            <TableHead>{t('Ustvarjeno')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {companies.data.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={6}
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
                                <TableCell>{company.members_count}</TableCell>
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

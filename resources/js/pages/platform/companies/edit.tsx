import { Head, Link, router, useForm } from '@inertiajs/react';
import { History, LogIn } from 'lucide-react';
import CompanyController from '@/actions/App/Http/Controllers/Platform/CompanyController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import CompanyImpersonateMenu from '@/components/platform/company-impersonate-menu';
import CompanyMembers from '@/components/platform/company-members';
import type {
    PlatformInvitation,
    PlatformMember,
} from '@/components/platform/company-members';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { formatDate } from '@/lib/format';
import { switchMethod } from '@/routes/companies';
import { index as auditIndex } from '@/routes/platform/audit';
import { index as companiesIndex } from '@/routes/platform/companies';
import type { PlanOption } from '@/types';
import { t, lt } from '@/lib/i18n';

type ModuleSetting = 'plan' | 'on' | 'off';

type Props = {
    company: {
        id: number;
        name: string;
        slug: string;
        plan: string;
        is_active: boolean;
        created_at: string | null;
    };
    modules: {
        key: string;
        label: string;
        in_plan: boolean;
        setting: ModuleSetting;
        enabled: boolean;
    }[];
    members: PlatformMember[];
    invitations: PlatformInvitation[];
    roles: { id: number; name: string }[];
    plans: PlanOption[];
};

export default function EditCompany({
    company,
    modules,
    members,
    invitations,
    roles,
    plans,
}: Props) {
    return (
        <>
            <Head title={company.name} />

            <div className="flex flex-col gap-10 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={company.name}
                        description={t(
                            'moji-termini.si/:slug · ustvarjeno :date',
                            {
                                slug: company.slug,
                                date: formatDate(company.created_at),
                            },
                        )}
                    />
                    <div className="flex flex-wrap justify-end gap-2">
                        <CompanyImpersonateMenu
                            companyId={company.id}
                            companyName={company.name}
                            withLabel
                        />
                        <Button variant="outline" asChild>
                            <Link
                                href={auditIndex({
                                    query: { company: company.id },
                                })}
                            >
                                <History />
                                {t('Dnevnik')}
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.post(switchMethod(company.id).url)
                            }
                        >
                            <LogIn />
                            {t('Vstopi v podjetje')}
                        </Button>
                    </div>
                </div>

                <DetailsForm company={company} plans={plans} />
                <ModulesForm company={company} modules={modules} />

                <CompanyMembers
                    companyId={company.id}
                    companyName={company.name}
                    members={members}
                    invitations={invitations}
                    roles={roles}
                />
            </div>
        </>
    );
}

function DetailsForm({
    company,
    plans,
}: {
    company: Props['company'];
    plans: PlanOption[];
}) {
    const form = useForm({
        name: company.name,
        slug: company.slug,
        plan: company.plan,
        is_active: company.is_active,
    });

    return (
        <section className="space-y-4">
            <Heading variant="small" title={t('Podatki in paket')} />
            <form
                className="grid max-w-2xl gap-4 md:grid-cols-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.submit(CompanyController.update(company.id), {
                        preserveScroll: true,
                    });
                }}
            >
                <div className="grid gap-2">
                    <Label htmlFor="name">{t('Ime')}</Label>
                    <Input
                        id="name"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                    <InputError message={form.errors.name} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="slug">{t('Naslov')}</Label>
                    <Input
                        id="slug"
                        value={form.data.slug}
                        onChange={(e) => form.setData('slug', e.target.value)}
                    />
                    <InputError message={form.errors.slug} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="plan">{t('Paket')}</Label>
                    <Select
                        value={form.data.plan}
                        onValueChange={(value) => form.setData('plan', value)}
                    >
                        <SelectTrigger id="plan">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {plans.map((plan) => (
                                <SelectItem key={plan.value} value={plan.value}>
                                    {plan.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <InputError message={form.errors.plan} />
                </div>
                <label className="flex items-center gap-2 self-end pb-2 text-sm">
                    <Checkbox
                        checked={form.data.is_active}
                        onCheckedChange={(checked) =>
                            form.setData('is_active', checked === true)
                        }
                    />
                    {t('Podjetje je aktivno')}
                </label>
                <div>
                    <Button disabled={form.processing}>
                        {form.processing && <Spinner />}
                        {t('Shrani')}
                    </Button>
                </div>
            </form>
        </section>
    );
}

const settingLabels: Record<ModuleSetting, string> = {
    plan: lt('Po paketu'),
    on: lt('Vedno vklopljen'),
    off: lt('Izklopljen'),
};

function ModulesForm({
    company,
    modules,
}: {
    company: Props['company'];
    modules: Props['modules'];
}) {
    const form = useForm({
        modules: Object.fromEntries(
            modules.map((module) => [module.key, module.setting]),
        ) as Record<string, ModuleSetting>,
    });

    const enabled = (module: Props['modules'][number]) => {
        const setting = form.data.modules[module.key];

        return setting === 'plan' ? module.in_plan : setting === 'on';
    };

    return (
        <section className="space-y-4">
            <Heading
                variant="small"
                title={t('Moduli')}
                description={t(
                    'Izjeme od paketa veljajo samo za to podjetje. Izklopljen modul izgine vsem zaposlenim, vloge ostanejo nespremenjene.',
                )}
            />
            <Table className="max-w-3xl">
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('Modul')}</TableHead>
                        <TableHead>{t('V paketu')}</TableHead>
                        <TableHead>{t('Nastavitev')}</TableHead>
                        <TableHead>{t('Stanje')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {modules.map((module) => (
                        <TableRow key={module.key}>
                            <TableCell className="font-medium">
                                {module.label}
                            </TableCell>
                            <TableCell>
                                {module.in_plan ? 'da' : 'ne'}
                            </TableCell>
                            <TableCell>
                                <Select
                                    value={form.data.modules[module.key]}
                                    onValueChange={(value) =>
                                        form.setData('modules', {
                                            ...form.data.modules,
                                            [module.key]:
                                                value as ModuleSetting,
                                        })
                                    }
                                >
                                    <SelectTrigger className="h-8 w-44">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {(['plan', 'on', 'off'] as const).map(
                                            (value) => (
                                                <SelectItem
                                                    key={value}
                                                    value={value}
                                                >
                                                    {t(settingLabels[value])}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                            </TableCell>
                            <TableCell>
                                {enabled(module) ? (
                                    <Badge variant="secondary">
                                        {t('Vklopljen')}
                                    </Badge>
                                ) : (
                                    <Badge variant="outline">
                                        {t('Izklopljen')}
                                    </Badge>
                                )}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <Button
                disabled={form.processing || !form.isDirty}
                onClick={() =>
                    form.submit(CompanyController.updateModules(company.id), {
                        preserveScroll: true,
                        onSuccess: () => form.setDefaults(),
                    })
                }
            >
                {form.processing && <Spinner />}
                {t('Shrani module')}
            </Button>
        </section>
    );
}

EditCompany.layout = {
    breadcrumbs: [{ title: lt('Podjetja'), href: companiesIndex() }],
};

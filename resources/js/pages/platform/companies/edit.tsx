import { Head, Link, router, useForm } from '@inertiajs/react';
import { History, LogIn } from 'lucide-react';
import CompanyController from '@/actions/App/Http/Controllers/Platform/CompanyController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
    members: {
        user_id: number;
        name: string;
        email: string;
        role: string;
        is_owner: boolean;
        is_active: boolean;
    }[];
    invitations: {
        id: number;
        email: string;
        role: string;
        expires_at: string;
        is_expired: boolean;
    }[];
    plans: PlanOption[];
};

export default function EditCompany({
    company,
    modules,
    members,
    invitations,
    plans,
}: Props) {
    return (
        <>
            <Head title={company.name} />

            <div className="flex flex-col gap-10 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={company.name}
                        description={`moji-termini.si/${company.slug} · ustvarjeno ${formatDate(company.created_at)}`}
                    />
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link
                                href={auditIndex({
                                    query: { company: company.id },
                                })}
                            >
                                <History />
                                Dnevnik
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.post(switchMethod(company.id).url)
                            }
                        >
                            <LogIn />
                            Vstopi v podjetje
                        </Button>
                    </div>
                </div>

                <DetailsForm company={company} plans={plans} />
                <ModulesForm company={company} modules={modules} />

                <section className="space-y-3">
                    <Heading variant="small" title="Zaposleni" />
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Zaposleni</TableHead>
                                <TableHead>Vloga</TableHead>
                                <TableHead>Stanje</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {members.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={3}
                                        className="text-muted-foreground"
                                    >
                                        Podjetje še nima zaposlenih.
                                    </TableCell>
                                </TableRow>
                            )}
                            {members.map((member) => (
                                <TableRow key={member.user_id}>
                                    <TableCell>
                                        <div className="font-medium">
                                            {member.name}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {member.email}
                                        </div>
                                    </TableCell>
                                    <TableCell>{member.role}</TableCell>
                                    <TableCell>
                                        {member.is_active ? (
                                            <Badge variant="secondary">
                                                Aktiven
                                            </Badge>
                                        ) : (
                                            <Badge variant="outline">
                                                Onemogočen
                                            </Badge>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>

                    {invitations.length > 0 && (
                        <div className="space-y-1 text-sm">
                            <div className="font-medium">Čakajoča vabila</div>
                            {invitations.map((invitation) => (
                                <div
                                    key={invitation.id}
                                    className="text-muted-foreground"
                                >
                                    {invitation.email} · {invitation.role} ·{' '}
                                    {invitation.is_expired
                                        ? 'poteklo'
                                        : `velja do ${formatDate(invitation.expires_at)}`}
                                </div>
                            ))}
                        </div>
                    )}
                </section>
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
            <Heading variant="small" title="Podatki in paket" />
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
                    <Label htmlFor="name">Ime</Label>
                    <Input
                        id="name"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                    <InputError message={form.errors.name} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="slug">Naslov</Label>
                    <Input
                        id="slug"
                        value={form.data.slug}
                        onChange={(e) => form.setData('slug', e.target.value)}
                    />
                    <InputError message={form.errors.slug} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="plan">Paket</Label>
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
                    Podjetje je aktivno
                </label>
                <div>
                    <Button disabled={form.processing}>
                        {form.processing && <Spinner />}
                        Shrani
                    </Button>
                </div>
            </form>
        </section>
    );
}

const settingLabels: Record<ModuleSetting, string> = {
    plan: 'Po paketu',
    on: 'Vedno vklopljen',
    off: 'Izklopljen',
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
                title="Moduli"
                description="Izjeme od paketa veljajo samo za to podjetje. Izklopljen modul izgine vsem zaposlenim, vloge ostanejo nespremenjene."
            />
            <Table className="max-w-3xl">
                <TableHeader>
                    <TableRow>
                        <TableHead>Modul</TableHead>
                        <TableHead>V paketu</TableHead>
                        <TableHead>Nastavitev</TableHead>
                        <TableHead>Stanje</TableHead>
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
                                                    {settingLabels[value]}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                            </TableCell>
                            <TableCell>
                                {enabled(module) ? (
                                    <Badge variant="secondary">Vklopljen</Badge>
                                ) : (
                                    <Badge variant="outline">Izklopljen</Badge>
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
                Shrani module
            </Button>
        </section>
    );
}

EditCompany.layout = {
    breadcrumbs: [{ title: 'Podjetja', href: companiesIndex() }],
};

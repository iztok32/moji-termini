import { Form, Head, Link, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import RoleController from '@/actions/App/Http/Controllers/Company/RoleController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { navIcon } from '@/lib/nav-icons';
import { firstError } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as rolesIndex } from '@/routes/company/roles';
import type { Permission, RoleType, ServerNavItem } from '@/types';
import { t, lt } from '@/lib/i18n';

type RoleSummary = {
    id: number;
    name: string;
    type: RoleType;
    description: string | null;
    members_count: number;
};

type SelectedRole = Omit<RoleSummary, 'members_count'> & {
    permissions: Permission[];
    can_edit: boolean;
    can_delete: boolean;
    menu_preview: ServerNavItem[];
};

type ModuleRow = {
    key: string;
    label: string;
    in_plan: boolean;
    actions: { permission: Permission; label: string }[];
};

type Props = {
    roles: RoleSummary[];
    selected: SelectedRole | null;
    modules: ModuleRow[];
    grantable: Permission[];
    can_manage: boolean;
};

const typeLabels: Record<RoleType, string> = {
    owner: lt('Lastnik'),
    system: lt('Privzeta'),
    custom: lt('Lastna'),
};

export default function Roles({
    roles,
    selected,
    modules,
    grantable,
    can_manage,
}: Props) {
    return (
        <>
            <Head title={t('Vloge in pravice')} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={t('Vloge in pravice')}
                        description={t(
                            'Vloga določa, kaj zaposleni v podjetju vidijo in smejo početi.',
                        )}
                    />
                    {can_manage && <CreateRoleDialog />}
                </div>

                <div className="grid gap-6 lg:grid-cols-[16rem_1fr]">
                    <nav className="flex flex-col gap-1">
                        {roles.map((role) => (
                            <Link
                                key={role.id}
                                href={rolesIndex({ query: { role: role.id } })}
                                preserveScroll
                                className={cn(
                                    'flex items-center justify-between rounded-md px-3 py-2 text-sm hover:bg-muted',
                                    selected?.id === role.id &&
                                        'bg-muted font-medium',
                                )}
                            >
                                <span className="truncate">{role.name}</span>
                                <span className="text-xs text-muted-foreground">
                                    {role.members_count}
                                </span>
                            </Link>
                        ))}
                    </nav>

                    {selected && (
                        <RoleEditor
                            key={selected.id}
                            role={selected}
                            modules={modules}
                            grantable={grantable}
                        />
                    )}
                </div>
            </div>
        </>
    );
}

function RoleEditor({
    role,
    modules,
    grantable,
}: {
    role: SelectedRole;
    modules: ModuleRow[];
    grantable: Permission[];
}) {
    const form = useForm({
        name: role.name,
        description: role.description ?? '',
        permissions: role.permissions,
    });

    const toggle = (permission: Permission, checked: boolean) =>
        form.setData(
            'permissions',
            checked
                ? [...form.data.permissions, permission]
                : form.data.permissions.filter((p) => p !== permission),
        );

    const save = () =>
        form.put(RoleController.update(role.id).url, {
            preserveScroll: true,
            onError: (errors) => toast.error(firstError(errors)),
        });

    const remove = () => {
        if (confirm(t('Izbrišem vlogo :name?', { name: role.name }))) {
            router.delete(RoleController.destroy(role.id).url, {
                onError: (errors) => toast.error(firstError(errors)),
            });
        }
    };

    return (
        <div className="grid gap-6 xl:grid-cols-[1fr_16rem]">
            <div className="space-y-6">
                <div className="flex items-center gap-2">
                    <h3 className="text-lg font-semibold">{role.name}</h3>
                    <Badge variant="secondary">
                        {t(typeLabels[role.type])}
                    </Badge>
                </div>

                {role.type === 'owner' && (
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'Lastnik ima vedno vse pravice modulov, ki jih ima podjetje v paketu. Vloge ni mogoče urejati.',
                        )}
                    </p>
                )}

                {role.can_edit && (
                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="name">{t('Ime vloge')}</Label>
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                            <InputError message={form.errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="description">{t('Opis')}</Label>
                            <Textarea
                                id="description"
                                rows={1}
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                            />
                        </div>
                    </div>
                )}

                <div className="divide-y rounded-lg border">
                    {modules.map((module) => (
                        <div
                            key={module.key}
                            className={cn(
                                'flex flex-col gap-2 p-3 md:flex-row md:items-center',
                                !module.in_plan && 'opacity-50',
                            )}
                        >
                            <div className="w-48 shrink-0 text-sm font-medium">
                                {module.label}
                                {!module.in_plan && (
                                    <span className="block text-xs font-normal text-muted-foreground">
                                        {t('Ni v paketu podjetja')}
                                    </span>
                                )}
                            </div>
                            <div className="flex flex-wrap gap-x-5 gap-y-2">
                                {module.actions.map(({ permission, label }) => {
                                    const id = `perm-${permission}`;
                                    const disabled =
                                        !role.can_edit ||
                                        !module.in_plan ||
                                        !grantable.includes(permission);

                                    return (
                                        <label
                                            key={permission}
                                            htmlFor={id}
                                            className={cn(
                                                'flex items-center gap-2 text-sm',
                                                disabled
                                                    ? 'cursor-not-allowed text-muted-foreground'
                                                    : 'cursor-pointer',
                                            )}
                                        >
                                            <Checkbox
                                                id={id}
                                                checked={form.data.permissions.includes(
                                                    permission,
                                                )}
                                                disabled={disabled}
                                                onCheckedChange={(checked) =>
                                                    toggle(
                                                        permission,
                                                        checked === true,
                                                    )
                                                }
                                            />
                                            {label}
                                        </label>
                                    );
                                })}
                            </div>
                        </div>
                    ))}
                </div>
                <InputError message={form.errors.permissions} />

                {(role.can_edit || role.can_delete) && (
                    <div className="flex gap-2">
                        {role.can_edit && (
                            <Button onClick={save} disabled={form.processing}>
                                {form.processing && <Spinner />}
                                {t('Shrani')}
                            </Button>
                        )}
                        {role.can_delete && (
                            <Button variant="destructive" onClick={remove}>
                                {t('Izbriši vlogo')}
                            </Button>
                        )}
                    </div>
                )}
            </div>

            <aside className="space-y-2">
                <h4 className="text-sm font-medium">{t('Meni za to vlogo')}</h4>
                <ul className="space-y-1 rounded-lg border p-3 text-sm">
                    <li className="flex items-center gap-2">
                        {(() => {
                            const Icon = navIcon('layout-grid');

                            return <Icon className="size-4" />;
                        })()}
                        {t('Nadzorna plošča')}
                    </li>
                    {role.menu_preview.map((item) => {
                        const Icon = navIcon(item.icon);

                        return (
                            <li
                                key={item.href}
                                className="flex items-center gap-2"
                            >
                                <Icon className="size-4" />
                                {item.title}
                            </li>
                        );
                    })}
                </ul>
                <p className="text-xs text-muted-foreground">
                    {t('Predogled velja za shranjene pravice.')}
                </p>
            </aside>
        </div>
    );
}

function CreateRoleDialog() {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button>
                    <Plus />
                    {t('Nova vloga')}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('Nova vloga')}</DialogTitle>
                    <DialogDescription>
                        {t('Pravice vlogi določite po ustvarjanju.')}
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...RoleController.store.form()}
                    transform={(data) => ({ ...data, permissions: [] })}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="new-name">
                                    {t('Ime vloge')}
                                </Label>
                                <Input
                                    id="new-name"
                                    name="name"
                                    required
                                    autoFocus
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="new-description">
                                    {t('Opis')}
                                </Label>
                                <Textarea
                                    id="new-description"
                                    name="description"
                                />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>
                                    {processing && <Spinner />}
                                    {t('Ustvari')}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

Roles.layout = {
    breadcrumbs: [{ title: lt('Vloge in pravice'), href: rolesIndex() }],
};

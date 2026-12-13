import { Form, Head, router } from '@inertiajs/react';
import { MoreHorizontal, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import InvitationController from '@/actions/App/Http/Controllers/Company/InvitationController';
import MemberController from '@/actions/App/Http/Controllers/Company/MemberController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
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
import { firstError, formatDate } from '@/lib/format';
import { index as membersIndex } from '@/routes/company/members';
import type { RoleType } from '@/types';
import { t, lt } from '@/lib/i18n';

type Member = {
    user_id: number;
    name: string;
    email: string;
    role: { id: number; name: string; type: RoleType };
    is_active: boolean;
    joined_at: string | null;
    is_self: boolean;
    can_manage: boolean;
};

type PendingInvitation = {
    id: number;
    email: string;
    role: string;
    invited_by: string | null;
    expires_at: string;
    is_expired: boolean;
    can_manage: boolean;
};

type Props = {
    members: Member[];
    invitations: PendingInvitation[];
    assignable_roles: { id: number; name: string }[];
    can: { invite: boolean; edit: boolean; remove: boolean };
};

const options = {
    preserveScroll: true,
    onError: (errors: Record<string, string>) =>
        toast.error(firstError(errors)),
};

export default function Members({
    members,
    invitations,
    assignable_roles,
    can,
}: Props) {
    const updateMember = (
        member: Member,
        data: { role_id?: number; is_active?: boolean },
    ) =>
        router.patch(
            MemberController.update(member.user_id).url,
            data,
            options,
        );

    const removeMember = (member: Member) => {
        if (confirm(t('Odstranim :name iz podjetja?', { name: member.name }))) {
            router.delete(
                MemberController.destroy(member.user_id).url,
                options,
            );
        }
    };

    return (
        <>
            <Head title={t('Zaposleni')} />

            <div className="flex flex-col gap-8 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={t('Zaposleni')}
                        description={t(
                            'Kdo ima dostop do podjetja in s kakšno vlogo.',
                        )}
                    />
                    {can.invite && <InviteDialog roles={assignable_roles} />}
                </div>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('Zaposleni')}</TableHead>
                            <TableHead>{t('Vloga')}</TableHead>
                            <TableHead>{t('Stanje')}</TableHead>
                            <TableHead>{t('Od')}</TableHead>
                            <TableHead className="w-10" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {members.map((member) => (
                            <TableRow key={member.user_id}>
                                <TableCell>
                                    <div className="font-medium">
                                        {member.name}
                                        {member.is_self && (
                                            <span className="ml-1 font-normal text-muted-foreground">
                                                {t('(vi)')}
                                            </span>
                                        )}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {member.email}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    {can.edit && member.can_manage ? (
                                        <Select
                                            value={String(member.role.id)}
                                            onValueChange={(value) =>
                                                updateMember(member, {
                                                    role_id: Number(value),
                                                })
                                            }
                                        >
                                            <SelectTrigger className="h-8 w-44">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {assignable_roles.map(
                                                    (role) => (
                                                        <SelectItem
                                                            key={role.id}
                                                            value={String(
                                                                role.id,
                                                            )}
                                                        >
                                                            {role.name}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>
                                    ) : (
                                        member.role.name
                                    )}
                                </TableCell>
                                <TableCell>
                                    {member.is_active ? (
                                        <Badge variant="secondary">
                                            {t('Aktiven')}
                                        </Badge>
                                    ) : (
                                        <Badge variant="outline">
                                            {t('Onemogočen')}
                                        </Badge>
                                    )}
                                </TableCell>
                                <TableCell>
                                    {formatDate(member.joined_at)}
                                </TableCell>
                                <TableCell>
                                    {member.can_manage &&
                                        (can.edit || can.remove) && (
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={t(
                                                            'Dejanja',
                                                        )}
                                                    >
                                                        <MoreHorizontal />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    {can.edit && (
                                                        <DropdownMenuItem
                                                            onSelect={() =>
                                                                updateMember(
                                                                    member,
                                                                    {
                                                                        is_active:
                                                                            !member.is_active,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            {member.is_active
                                                                ? t(
                                                                      'Onemogoči dostop',
                                                                  )
                                                                : t(
                                                                      'Omogoči dostop',
                                                                  )}
                                                        </DropdownMenuItem>
                                                    )}
                                                    {can.remove && (
                                                        <DropdownMenuItem
                                                            variant="destructive"
                                                            onSelect={() =>
                                                                removeMember(
                                                                    member,
                                                                )
                                                            }
                                                        >
                                                            {t(
                                                                'Odstrani iz podjetja',
                                                            )}
                                                        </DropdownMenuItem>
                                                    )}
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>

                {invitations.length > 0 && (
                    <div className="space-y-3">
                        <Heading
                            variant="small"
                            title={t('Čakajoča vabila')}
                            description={t(
                                'Vabilo velja 7 dni; ponovno pošiljanje ga podaljša.',
                            )}
                        />
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('E-naslov')}</TableHead>
                                    <TableHead>{t('Vloga')}</TableHead>
                                    <TableHead>{t('Velja do')}</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {invitations.map((invitation) => (
                                    <TableRow key={invitation.id}>
                                        <TableCell>
                                            <div>{invitation.email}</div>
                                            {invitation.invited_by && (
                                                <div className="text-xs text-muted-foreground">
                                                    {t('Povabil:')}{' '}
                                                    {invitation.invited_by}
                                                </div>
                                            )}
                                        </TableCell>
                                        <TableCell>{invitation.role}</TableCell>
                                        <TableCell>
                                            {invitation.is_expired ? (
                                                <Badge variant="outline">
                                                    {t('Poteklo')}
                                                </Badge>
                                            ) : (
                                                formatDate(
                                                    invitation.expires_at,
                                                )
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {can.invite &&
                                                invitation.can_manage && (
                                                    <div className="flex justify-end gap-2">
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() =>
                                                                router.post(
                                                                    InvitationController.resend(
                                                                        invitation.id,
                                                                    ).url,
                                                                    {},
                                                                    options,
                                                                )
                                                            }
                                                        >
                                                            {t('Pošlji znova')}
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                router.delete(
                                                                    InvitationController.destroy(
                                                                        invitation.id,
                                                                    ).url,
                                                                    options,
                                                                )
                                                            }
                                                        >
                                                            {t('Prekliči')}
                                                        </Button>
                                                    </div>
                                                )}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}
            </div>
        </>
    );
}

function InviteDialog({ roles }: { roles: { id: number; name: string }[] }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button>
                    <UserPlus />
                    {t('Povabi')}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('Povabi zaposlenega')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'Na e-naslov pošljemo povezavo. Ko se prijavi ali registrira s tem naslovom, postane član podjetja z izbrano vlogo.',
                        )}
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...InvitationController.store.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="email">E-naslov</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    required
                                    autoFocus
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="role_id">{t('Vloga')}</Label>
                                <Select
                                    name="role_id"
                                    defaultValue={String(
                                        roles[roles.length - 1]?.id ?? '',
                                    )}
                                >
                                    <SelectTrigger id="role_id">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {roles.map((role) => (
                                            <SelectItem
                                                key={role.id}
                                                value={String(role.id)}
                                            >
                                                {role.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.role_id} />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>
                                    {processing && <Spinner />}
                                    {t('Pošlji vabilo')}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

Members.layout = {
    breadcrumbs: [{ title: lt('Zaposleni'), href: membersIndex() }],
};

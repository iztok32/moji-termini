import { Form, router } from '@inertiajs/react';
import { Eye, MoreHorizontal, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import CompanyMemberController from '@/actions/App/Http/Controllers/Platform/CompanyMemberController';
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
import { impersonate } from '@/lib/impersonate';
import { t } from '@/lib/i18n';

export type PlatformMember = {
    user_id: number;
    name: string;
    email: string;
    role: string;
    role_id: number;
    is_owner: boolean;
    is_superadmin: boolean;
    is_active: boolean;
    joined_at: string | null;
};

export type PlatformInvitation = {
    id: number;
    email: string;
    role: string;
    expires_at: string;
    is_expired: boolean;
};

type Role = { id: number; name: string };

const options = {
    preserveScroll: true,
    onError: (errors: Record<string, string>) =>
        toast.error(firstError(errors)),
};

/**
 * Zaposleni in vabila podjetja v Platformi: superadmin ureja vloge, dostop in vabila
 * po enakih pravilih kot lastnik (podjetje mora imeti vsaj enega aktivnega lastnika).
 */
export default function CompanyMembers({
    companyId,
    companyName,
    members,
    invitations,
    roles,
}: {
    companyId: number;
    companyName: string;
    members: PlatformMember[];
    invitations: PlatformInvitation[];
    roles: Role[];
}) {
    const update = (
        member: PlatformMember,
        data: { role_id?: number; is_active?: boolean },
    ) =>
        router.patch(
            CompanyMemberController.update({
                company: companyId,
                member: member.user_id,
            }).url,
            data,
            options,
        );

    const remove = (member: PlatformMember) => {
        if (confirm(t('Odstranim :name iz podjetja?', { name: member.name }))) {
            router.delete(
                CompanyMemberController.destroy({
                    company: companyId,
                    member: member.user_id,
                }).url,
                options,
            );
        }
    };

    const invitationAction = (
        invitation: PlatformInvitation,
        action: 'resend' | 'cancel',
    ) => {
        const args = { company: companyId, invitation: invitation.id };

        if (action === 'resend') {
            router.post(
                CompanyMemberController.resendInvitation(args).url,
                {},
                options,
            );
        } else if (
            confirm(
                t('Prekličem vabilo za :email?', { email: invitation.email }),
            )
        ) {
            router.delete(
                CompanyMemberController.cancelInvitation(args).url,
                options,
            );
        }
    };

    return (
        <section className="space-y-4">
            <div className="flex flex-wrap items-start justify-between gap-4">
                <Heading
                    variant="small"
                    title={t('Zaposleni')}
                    description={t(
                        'Vloge, dostop in vabila urejate kot lastnik. Podjetje mora imeti vsaj enega aktivnega lastnika.',
                    )}
                />
                <InviteDialog companyId={companyId} roles={roles} />
            </div>

            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('Zaposleni')}</TableHead>
                        <TableHead>{t('Vloga')}</TableHead>
                        <TableHead>{t('Stanje')}</TableHead>
                        <TableHead className="w-12" />
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {members.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={4}
                                className="text-muted-foreground"
                            >
                                {t('Podjetje še nima zaposlenih.')}
                            </TableCell>
                        </TableRow>
                    )}
                    {members.map((member) => (
                        <TableRow key={member.user_id}>
                            <TableCell>
                                <div className="font-medium">{member.name}</div>
                                <div className="text-xs text-muted-foreground">
                                    {member.email}
                                    {member.joined_at &&
                                        t(' · od :date', {
                                            date: formatDate(member.joined_at),
                                        })}
                                </div>
                            </TableCell>
                            <TableCell>
                                <Select
                                    value={String(member.role_id)}
                                    onValueChange={(value) =>
                                        update(member, {
                                            role_id: Number(value),
                                        })
                                    }
                                >
                                    <SelectTrigger
                                        className="h-8 w-44"
                                        aria-label={t('Vloga: :name', {
                                            name: member.name,
                                        })}
                                    >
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
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label={t('Možnosti: :name', {
                                                name: member.name,
                                            })}
                                        >
                                            <MoreHorizontal />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        {!member.is_superadmin && (
                                            <DropdownMenuItem
                                                onSelect={() =>
                                                    impersonate({
                                                        id: member.user_id,
                                                        name: member.name,
                                                        email: member.email,
                                                        role: member.role,
                                                        company: {
                                                            id: companyId,
                                                            name: companyName,
                                                        },
                                                    })
                                                }
                                            >
                                                <Eye />
                                                {t('Prevzemi pogled')}
                                            </DropdownMenuItem>
                                        )}
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                update(member, {
                                                    is_active:
                                                        !member.is_active,
                                                })
                                            }
                                        >
                                            {member.is_active
                                                ? t('Onemogoči dostop')
                                                : t('Omogoči dostop')}
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            className="text-destructive"
                                            onSelect={() => remove(member)}
                                        >
                                            {t('Odstrani iz podjetja')}
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>

            {invitations.length > 0 && (
                <div className="space-y-2">
                    <div className="text-sm font-medium">
                        {t('Čakajoča vabila')}
                    </div>
                    <Table>
                        <TableBody>
                            {invitations.map((invitation) => (
                                <TableRow key={invitation.id}>
                                    <TableCell className="font-medium">
                                        {invitation.email}
                                    </TableCell>
                                    <TableCell>{invitation.role}</TableCell>
                                    <TableCell className="text-sm text-muted-foreground">
                                        {invitation.is_expired
                                            ? t('Poteklo')
                                            : t('Velja do :date', {
                                                  date: formatDate(
                                                      invitation.expires_at,
                                                  ),
                                              })}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            onClick={() =>
                                                invitationAction(
                                                    invitation,
                                                    'resend',
                                                )
                                            }
                                        >
                                            {t('Pošlji znova')}
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            className="text-destructive"
                                            onClick={() =>
                                                invitationAction(
                                                    invitation,
                                                    'cancel',
                                                )
                                            }
                                        >
                                            {t('Prekliči')}
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            )}
        </section>
    );
}

function InviteDialog({
    companyId,
    roles,
}: {
    companyId: number;
    roles: Role[];
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline">
                    <UserPlus />
                    {t('Povabi zaposlenega')}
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
                    {...CompanyMemberController.invite.form(companyId)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="invite-email">
                                    {t('E-naslov')}
                                </Label>
                                <Input
                                    id="invite-email"
                                    name="email"
                                    type="email"
                                    required
                                    autoFocus
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="invite-role">
                                    {t('Vloga')}
                                </Label>
                                <Select
                                    name="role_id"
                                    defaultValue={String(
                                        roles[roles.length - 1]?.id ?? '',
                                    )}
                                >
                                    <SelectTrigger id="invite-role">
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

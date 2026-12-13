import { router } from '@inertiajs/react';
import { Building2, Eye, History, ShieldCheck } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import ImpersonationController from '@/actions/App/Http/Controllers/ImpersonationController';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useInitials } from '@/hooks/use-initials';
import {
    cancelImpersonation,
    usePendingImpersonation,
} from '@/lib/impersonate';
import type { ImpersonationTarget } from '@/lib/impersonate';
import { t } from '@/lib/i18n';

/**
 * Potrditev prevzema pogleda: koga (in v katerem podjetju) bo superadmin videl in kaj prevzem pomeni.
 * Izriše se enkrat v postavitvi; odpre ga impersonate().
 */
export default function ImpersonationDialog() {
    const pending = usePendingImpersonation();
    // Zadnji cilj ostane prikazan med animacijo zapiranja
    const [target, setTarget] = useState<ImpersonationTarget | null>(null);
    const [processing, setProcessing] = useState(false);
    const getInitials = useInitials();

    useEffect(() => {
        if (pending) {
            setTarget(pending);
        }
    }, [pending]);

    const confirm = () => {
        if (!target) {
            return;
        }

        router.post(
            ImpersonationController.start(target.id).url,
            target.company ? { company: target.company.id } : {},
            {
                onStart: () => setProcessing(true),
                onFinish: () => {
                    setProcessing(false);
                    cancelImpersonation();
                },
            },
        );
    };

    return (
        <Dialog
            open={pending !== null}
            onOpenChange={(open) =>
                !open && !processing && cancelImpersonation()
            }
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader className="items-center text-center sm:items-center sm:text-center">
                    <span className="flex size-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                        <Eye className="size-6" />
                    </span>
                    <DialogTitle className="pt-1">
                        {t('Prevzem pogleda')}
                    </DialogTitle>
                    <DialogDescription>
                        {t(
                            'Aplikacijo boste videli tako kot ta uporabnik: z njegovimi pravicami, podjetjem in jezikom.',
                        )}
                    </DialogDescription>
                </DialogHeader>

                {target && (
                    <div className="flex items-center gap-3 rounded-xl border bg-muted/40 p-3">
                        <Avatar className="size-10">
                            <AvatarFallback className="bg-primary/10 font-medium text-primary">
                                {getInitials(target.name)}
                            </AvatarFallback>
                        </Avatar>
                        <div className="min-w-0 flex-1">
                            <p className="truncate font-medium">
                                {target.name}
                            </p>
                            {target.email && (
                                <p className="truncate text-sm text-muted-foreground">
                                    {target.email}
                                </p>
                            )}
                            {target.company && (
                                <p className="mt-1 flex items-center gap-1 truncate text-xs text-muted-foreground">
                                    <Building2 className="size-3.5 shrink-0" />
                                    {target.role
                                        ? t(':company · :role', {
                                              company: target.company.name,
                                              role: target.role,
                                          })
                                        : target.company.name}
                                </p>
                            )}
                        </div>
                    </div>
                )}

                <ul className="space-y-2.5 text-sm">
                    <Point icon={<History className="size-4" />}>
                        {t(
                            'Začetek, konec in vsa dejanja med prevzemom se zapišejo v dnevnik z vašim imenom.',
                        )}
                    </Point>
                    <Point icon={<ShieldCheck className="size-4" />}>
                        {t(
                            'Profila, gesla, dvostopenjske prijave in passkeys med prevzemom ni mogoče spreminjati.',
                        )}
                    </Point>
                </ul>

                <DialogFooter className="gap-2 sm:gap-2">
                    <Button
                        variant="outline"
                        onClick={cancelImpersonation}
                        disabled={processing}
                    >
                        {t('Prekliči')}
                    </Button>
                    <Button onClick={confirm} disabled={processing}>
                        {processing ? <Spinner /> : <Eye />}
                        {t('Prevzemi pogled')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function Point({ icon, children }: { icon: ReactNode; children: ReactNode }) {
    return (
        <li className="flex gap-2.5 text-muted-foreground">
            <span className="mt-0.5 shrink-0 text-foreground">{icon}</span>
            <span>{children}</span>
        </li>
    );
}

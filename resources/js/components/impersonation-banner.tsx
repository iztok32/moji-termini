import { router, usePage } from '@inertiajs/react';
import { Eye, LogOut } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { leave } from '@/routes/impersonation';
import { t } from '@/lib/i18n';

/**
 * Plavajoča pasica med prevzemom pogleda: koga gleda superadmin in gumb za vrnitev na svoj račun.
 * Izriše se v vseh postavitvah (aplikacija, javne strani, prijava).
 */
export default function ImpersonationBanner() {
    const { auth, impersonator } = usePage().props;
    const [leaving, setLeaving] = useState(false);

    if (!impersonator || !auth.user) {
        return null;
    }

    return (
        <div
            role="status"
            className="fixed bottom-4 left-1/2 z-50 flex max-w-[calc(100vw-2rem)] -translate-x-1/2 items-center gap-3 rounded-full border border-amber-300 bg-amber-50 py-1.5 pr-1.5 pl-4 text-sm text-amber-950 shadow-lg dark:border-amber-700 dark:bg-amber-950 dark:text-amber-50"
        >
            <Eye className="size-4 shrink-0" aria-hidden />
            <span className="min-w-0 truncate">
                {t('Pogled uporabnika')}{' '}
                <strong className="font-semibold">{auth.user.name}</strong>
                <span className="hidden text-amber-800 sm:inline dark:text-amber-200">
                    {' '}
                    · {auth.user.email}
                </span>
            </span>
            <Button
                size="sm"
                className="shrink-0 rounded-full"
                disabled={leaving}
                onClick={() =>
                    router.post(
                        leave.url(),
                        {},
                        {
                            onStart: () => setLeaving(true),
                            onFinish: () => setLeaving(false),
                        },
                    )
                }
            >
                <LogOut />
                {t('Nazaj na svoj račun')}
            </Button>
        </div>
    );
}

import { Head, Link, usePage } from '@inertiajs/react';
import { Building2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { PlaceholderPattern } from '@/components/ui/placeholder-pattern';
import { dashboard } from '@/routes';
import { dashboard as platformDashboard } from '@/routes/platform';
import { t, lt } from '@/lib/i18n';

export default function Dashboard() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title={t('Nadzorna plošča')} />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                {!auth.company ? (
                    <div className="flex flex-1 flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 p-8 text-center dark:border-sidebar-border">
                        <Building2 className="size-10 text-muted-foreground" />
                        <h2 className="text-lg font-semibold">
                            {auth.user.is_superadmin
                                ? t('Niste vstopili v nobeno podjetje')
                                : t('Niste član nobenega podjetja')}
                        </h2>
                        <p className="max-w-md text-sm text-muted-foreground">
                            {auth.user.is_superadmin
                                ? t(
                                      'Podjetje izberite v administraciji platforme.',
                                  )
                                : t(
                                      'Ko vas podjetje doda med zaposlene, se bo tukaj prikazalo njegovo delo.',
                                  )}
                        </p>
                        {auth.user.is_superadmin && (
                            <Button asChild>
                                <Link href={platformDashboard()}>
                                    {t('Pregled platforme')}
                                </Link>
                            </Button>
                        )}
                    </div>
                ) : (
                    <>
                        <div className="grid auto-rows-min gap-4 md:grid-cols-3">
                            {[0, 1, 2].map((i) => (
                                <div
                                    key={i}
                                    className="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
                                >
                                    <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                                </div>
                            ))}
                        </div>
                        <div className="relative min-h-[100vh] flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                            <PlaceholderPattern className="absolute inset-0 size-full stroke-neutral-900/20 dark:stroke-neutral-100/20" />
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: lt('Nadzorna plošča'),
            href: dashboard(),
        },
    ],
};

import { Deferred, Head, Link, usePage } from '@inertiajs/react';
import { Building2, LayoutDashboard } from 'lucide-react';
import type { ComponentType } from 'react';
import AgendaWidget from '@/components/dashboard/agenda-widget';
import HourlyWidget from '@/components/dashboard/hourly-widget';
import OnboardingWidget from '@/components/dashboard/onboarding-widget';
import PendingWidget from '@/components/dashboard/pending-widget';
import RecentWidget from '@/components/dashboard/recent-widget';
import SessionsWidget from '@/components/dashboard/sessions-widget';
import StatsWidget from '@/components/dashboard/stats-widget';
import StaysWidget from '@/components/dashboard/stays-widget';
import TrendWidget from '@/components/dashboard/trend-widget';
import type {
    LayoutItem,
    WidgetData,
    WidgetKey,
} from '@/components/dashboard/types';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { formatLongDate } from '@/lib/dates';
import { t, lt } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { dashboard as platformDashboard } from '@/routes/platform';

// eslint-disable-next-line @typescript-eslint/no-explicit-any
const WIDGETS: Record<WidgetKey, ComponentType<{ data: any }>> = {
    onboarding: OnboardingWidget,
    stats: StatsWidget,
    pending: PendingWidget,
    agenda: AgendaWidget,
    stays: StaysWidget,
    sessions: SessionsWidget,
    hourly: HourlyWidget,
    trend: TrendWidget,
    recent: RecentWidget,
};

// Približna višina okvirja med nalaganjem
const SKELETON_HEIGHT: Partial<Record<WidgetKey, string>> = {
    stats: 'h-28',
    stays: 'h-96',
    agenda: 'h-80',
    hourly: 'h-80',
};

type Props = {
    layout: LayoutItem[];
    widgets?: WidgetData;
};

export default function Dashboard({ layout }: Props) {
    const { auth } = usePage().props;

    if (!auth.company) {
        return (
            <>
                <Head title={t('Nadzorna plošča')} />
                <div className="flex h-full flex-1 flex-col p-4">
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
                </div>
            </>
        );
    }

    return (
        <>
            <Head title={t('Nadzorna plošča')} />
            <div className="flex flex-col gap-4 p-4">
                <div>
                    <h1 className="text-xl font-semibold tracking-tight">
                        {t('Pozdravljeni, :name', {
                            name: auth.user.name.split(' ')[0],
                        })}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {auth.company.name} · {formatLongDate(new Date())}
                    </p>
                </div>

                {layout.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed p-10 text-center">
                        <LayoutDashboard className="size-8 text-muted-foreground" />
                        <p className="max-w-md text-sm text-muted-foreground">
                            {t(
                                'Za vašo vlogo na nadzorni plošči ni podatkov. Do svojih strani pridete prek menija.',
                            )}
                        </p>
                    </div>
                ) : (
                    <Deferred
                        data="widgets"
                        fallback={<Skeletons layout={layout} />}
                    >
                        <Widgets layout={layout} />
                    </Deferred>
                )}
            </div>
        </>
    );
}

function Widgets({ layout }: { layout: LayoutItem[] }) {
    const widgets = (usePage().props.widgets ?? {}) as WidgetData;

    return (
        <div className="grid gap-4 lg:grid-cols-2">
            {layout.map(({ key, size }) => {
                const Widget = WIDGETS[key];
                const data = widgets[key];

                return Widget && data ? (
                    <div
                        key={key}
                        className={cn(
                            'min-w-0',
                            size === 'full' && 'lg:col-span-2',
                        )}
                    >
                        <Widget data={data} />
                    </div>
                ) : null;
            })}
        </div>
    );
}

function Skeletons({ layout }: { layout: LayoutItem[] }) {
    return (
        <div className="grid gap-4 lg:grid-cols-2">
            {layout.map(({ key, size }) => (
                <Skeleton
                    key={key}
                    className={cn(
                        'rounded-xl',
                        SKELETON_HEIGHT[key] ?? 'h-64',
                        size === 'full' && 'lg:col-span-2',
                    )}
                />
            ))}
        </div>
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

import { Link } from '@inertiajs/react';
import {
    ArrowDownRight,
    ArrowUpRight,
    CalendarClock,
    CalendarDays,
    Hourglass,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { StatsData } from '@/components/dashboard/types';
import { formatPrice } from '@/components/offer/form';
import { formatDate, toIsoDate } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index } from '@/routes/company/bookings';

/** Ploščice: danes, čaka na potrditev, naslednjih 7 dni, prihodki ta mesec. */
export default function StatsWidget({ data }: { data: StatsData }) {
    const today = toIsoDate(new Date());

    return (
        <div
            className={cn(
                'grid gap-4 sm:grid-cols-2',
                data.revenue ? 'xl:grid-cols-4' : 'xl:grid-cols-3',
            )}
        >
            <Tile
                icon={CalendarDays}
                label={t('Danes')}
                value={data.today}
                note={
                    data.today > 0
                        ? t('še :count pred vami', {
                              count: data.today_remaining,
                          })
                        : t('danes ni rezervacij')
                }
                href={index({ query: { from: today, to: today } }).url}
            />
            <Tile
                icon={Hourglass}
                label={t('Čaka na potrditev')}
                value={data.pending}
                note={
                    data.pending > 0
                        ? t('potrdite ali zavrnite')
                        : t('vse je urejeno')
                }
                highlight={data.pending > 0}
                href={index({ query: { status: 'pending' } }).url}
            />
            <Tile
                icon={CalendarClock}
                label={t('Naslednjih 7 dni')}
                value={data.week}
                note={t('aktivne rezervacije od jutri')}
                href={index().url}
            />
            {data.revenue && (
                <Tile
                    icon={Wallet}
                    label={t('Prihodki ta mesec')}
                    value={formatPrice(data.revenue.current)}
                    note={t(
                        ':period · prejšnji mesec v istem obdobju :amount',
                        {
                            period: `${formatDate(data.revenue.from, { year: undefined })}–${formatDate(data.revenue.to, { year: undefined })}`,
                            amount: formatPrice(data.revenue.previous),
                        },
                    )}
                    delta={[data.revenue.current, data.revenue.previous]}
                />
            )}
        </div>
    );
}

function Tile({
    icon: Icon,
    label,
    value,
    note,
    href,
    highlight,
    delta,
}: {
    icon: LucideIcon;
    label: string;
    value: number | string;
    note: string;
    href?: string;
    highlight?: boolean;
    delta?: [number, number];
}) {
    const change =
        delta && delta[1] > 0
            ? Math.round(((delta[0] - delta[1]) / delta[1]) * 100)
            : null;

    const body = (
        <>
            <div className="flex items-center justify-between gap-2 text-sm text-muted-foreground">
                {label}
                <Icon
                    className={cn(
                        'size-4',
                        highlight && 'text-amber-600 dark:text-amber-400',
                    )}
                />
            </div>
            <div className="mt-1 flex items-baseline gap-2">
                <span className="text-3xl font-semibold tabular-nums">
                    {value}
                </span>
                {change !== null && (
                    <span
                        className={cn(
                            'inline-flex items-center text-xs font-medium',
                            change >= 0
                                ? 'text-emerald-700 dark:text-emerald-400'
                                : 'text-red-700 dark:text-red-400',
                        )}
                        title={t('glede na isto obdobje prejšnjega meseca')}
                    >
                        {change >= 0 ? (
                            <ArrowUpRight className="size-3.5" />
                        ) : (
                            <ArrowDownRight className="size-3.5" />
                        )}
                        {change >= 0 ? '+' : ''}
                        {change} %
                    </span>
                )}
            </div>
            <div className="mt-1 text-xs text-muted-foreground">{note}</div>
        </>
    );

    const className = cn(
        'rounded-xl border bg-card p-4',
        highlight && 'border-amber-300 dark:border-amber-800',
    );

    return href ? (
        <Link
            href={href}
            className={cn(
                className,
                'transition hover:border-primary/40 hover:bg-accent/40',
            )}
        >
            {body}
        </Link>
    ) : (
        <div className={className}>{body}</div>
    );
}

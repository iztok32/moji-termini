import { Link } from '@inertiajs/react';
import { BedDouble, LogIn, LogOut, Users } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { StayItem, StaysData } from '@/components/dashboard/types';
import WidgetCard from '@/components/dashboard/widget-card';
import {
    addDays,
    daysBetween,
    formatDate,
    parseDate,
    toIsoDate,
} from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { calendar, show } from '@/routes/company/bookings';

/**
 * Nočitve in najem po dnevih: prihodi in odhodi (danes/jutri), zasedenost nocoj in
 * mreža zasedenosti po virih za 14 dni.
 */
export default function StaysWidget({ data }: { data: StaysData }) {
    const [day, setDay] = useState<'today' | 'tomorrow'>('today');
    const rental = data.counts_days;
    const total = data.resources.length;

    return (
        <WidgetCard
            title={rental ? t('Najem') : t('Nastanitve')}
            icon={BedDouble}
            action={{
                label: t('Časovnica'),
                href: calendar({ query: { view: 'timeline' } }).url,
            }}
        >
            <div className="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                <div className="space-y-4">
                    <div className="grid grid-cols-2 gap-3">
                        <Mini
                            icon={BedDouble}
                            label={
                                rental ? t('Oddano danes') : t('Zasedeno nocoj')
                            }
                            value={`${data.occupied_tonight} / ${total}`}
                            percent={
                                total > 0
                                    ? Math.round(
                                          (data.occupied_tonight / total) * 100,
                                      )
                                    : null
                            }
                        />
                        <Mini
                            icon={Users}
                            label={rental ? t('Oseb') : t('Gostov nocoj')}
                            value={String(data.guests_tonight)}
                        />
                    </div>

                    <div className="inline-flex rounded-md border p-0.5 text-xs">
                        {(['today', 'tomorrow'] as const).map((d) => (
                            <button
                                key={d}
                                type="button"
                                onClick={() => setDay(d)}
                                className={cn(
                                    'rounded px-2.5 py-1 font-medium transition',
                                    day === d
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {d === 'today' ? t('Danes') : t('Jutri')}
                            </button>
                        ))}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <MoveList
                            icon={LogIn}
                            title={rental ? t('Prevzemi') : t('Prihodi')}
                            items={data.arrivals[day]}
                        />
                        <MoveList
                            icon={LogOut}
                            title={rental ? t('Vrnitve') : t('Odhodi')}
                            items={data.departures[day]}
                        />
                    </div>
                </div>

                <OccupancyGrid data={data} />
            </div>
        </WidgetCard>
    );
}

function Mini({
    icon: Icon,
    label,
    value,
    percent,
}: {
    icon: LucideIcon;
    label: string;
    value: string;
    percent?: number | null;
}) {
    return (
        <div className="rounded-lg bg-muted/50 p-3">
            <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                <Icon className="size-3.5" />
                {label}
            </div>
            <div className="mt-1 flex items-baseline gap-2">
                <span className="text-2xl font-semibold tabular-nums">
                    {value}
                </span>
                {percent != null && (
                    <span className="text-xs text-muted-foreground">
                        {percent} %
                    </span>
                )}
            </div>
        </div>
    );
}

function MoveList({
    icon: Icon,
    title,
    items,
}: {
    icon: LucideIcon;
    title: string;
    items: StayItem[];
}) {
    return (
        <div>
            <h3 className="mb-1.5 flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                <Icon className="size-3.5" />
                {title}
                <span className="font-normal">({items.length})</span>
            </h3>
            {items.length === 0 ? (
                <p className="text-sm text-muted-foreground">—</p>
            ) : (
                <ul className="space-y-1">
                    {items.map((item) => (
                        <li key={item.id}>
                            <Link
                                href={show(item.reference)}
                                className="block rounded-md px-2 py-1 text-sm hover:bg-accent"
                            >
                                <span className="block truncate font-medium">
                                    {item.customer_name}
                                    {item.status === 'pending' && (
                                        <span className="ml-1.5 text-xs font-normal text-amber-600 dark:text-amber-400">
                                            {t('čaka')}
                                        </span>
                                    )}
                                </span>
                                <span className="block truncate text-xs text-muted-foreground">
                                    {item.resource} · {item.guests}{' '}
                                    <Users className="inline size-3" />
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

/** Mreža: vrstica za vsak vir, stolpec za vsak dan; bivanje je trak od sredine dneva prihoda do sredine dneva odhoda. */
function OccupancyGrid({ data }: { data: StaysData }) {
    const from = parseDate(data.from);
    const days = Array.from({ length: data.days }, (_, i) => addDays(from, i));
    const cols = data.days * 2;

    return (
        <div className="min-w-0 overflow-x-auto">
            <div
                className="grid min-w-[560px] text-xs"
                style={{
                    gridTemplateColumns: `minmax(90px, 140px) repeat(${cols}, minmax(0, 1fr))`,
                }}
            >
                <div />
                {days.map((d, i) => {
                    const weekend = d.getDay() === 0 || d.getDay() === 6;

                    return (
                        <div
                            key={i}
                            className={cn(
                                'col-span-2 border-l pb-1 text-center leading-tight text-muted-foreground',
                                weekend && 'bg-muted/50',
                                i === 0 && 'font-semibold text-foreground',
                            )}
                        >
                            {formatDate(toIsoDate(d), {
                                weekday: 'narrow',
                                day: undefined,
                                month: undefined,
                                year: undefined,
                            })}
                            <br />
                            {d.getDate()}
                        </div>
                    );
                })}

                {data.resources.map((resource) => (
                    <div key={resource.id} className="contents">
                        <div className="flex items-center gap-1.5 truncate border-t py-1.5 pr-2 font-medium">
                            <span
                                className="size-2 shrink-0 rounded-full border"
                                style={{
                                    background: resource.color ?? undefined,
                                }}
                            />
                            <span className="truncate">{resource.name}</span>
                        </div>
                        <div
                            className="relative grid border-t"
                            style={{
                                gridColumn: `span ${cols}`,
                                gridTemplateColumns: `repeat(${cols}, minmax(0, 1fr))`,
                            }}
                        >
                            {days.map((d, i) => (
                                <div
                                    key={i}
                                    className={cn(
                                        'col-span-2 border-l',
                                        (d.getDay() === 0 ||
                                            d.getDay() === 6) &&
                                            'bg-muted/50',
                                    )}
                                    style={{
                                        gridColumnStart: i * 2 + 1,
                                        gridRowStart: 1,
                                    }}
                                />
                            ))}
                            {resource.stays.map((stay) => {
                                const s = daysBetween(
                                    data.from,
                                    stay.starts_at,
                                );
                                const e = daysBetween(data.from, stay.ends_at);
                                const start = s < 0 ? 1 : s * 2 + 2;
                                const end = Math.min(cols + 1, e * 2 + 2);

                                if (end <= start) {
                                    return null;
                                }

                                return (
                                    <Link
                                        key={stay.id}
                                        href={show(stay.reference)}
                                        title={`${stay.customer_name} · ${formatDate(stay.starts_at)} – ${formatDate(stay.ends_at)}`}
                                        className={cn(
                                            'z-10 my-1 truncate rounded px-1.5 py-0.5 text-[11px] leading-4 font-medium text-white hover:opacity-90',
                                            stay.status === 'pending'
                                                ? 'bg-amber-500'
                                                : 'bg-primary',
                                            s < 0 && 'rounded-l-none',
                                        )}
                                        style={{
                                            gridColumnStart: start,
                                            gridColumnEnd: end,
                                            gridRowStart: 1,
                                            background:
                                                stay.status === 'pending'
                                                    ? undefined
                                                    : (resource.color ??
                                                      undefined),
                                        }}
                                    >
                                        {stay.customer_name}
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                ))}
            </div>
            <p className="mt-2 flex items-center gap-3 text-[11px] text-muted-foreground">
                <span className="inline-flex items-center gap-1">
                    <span className="size-2.5 rounded-sm bg-primary" />
                    {t('potrjeno')}
                </span>
                <span className="inline-flex items-center gap-1">
                    <span className="size-2.5 rounded-sm bg-amber-500" />
                    {t('čaka na potrditev')}
                </span>
            </p>
        </div>
    );
}

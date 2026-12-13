import { Link } from '@inertiajs/react';
import { LoadBar, loadTint } from '@/components/calendar/load-bar';
import type { CalendarProps } from '@/components/calendar/types';
import {
    bookingColor,
    isDone,
    loadOf,
    percent,
    touchesDay,
} from '@/components/calendar/types';
import {
    addDays,
    formatLongDate,
    formatTime,
    parseDate,
    toIsoDate,
    weekdayNames,
} from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { show } from '@/routes/company/bookings';

const VISIBLE_BOOKINGS = 3;
// Pas zasedenosti po virih ima smisel samo pri zmernem številu virov
const MAX_STRIP_RESOURCES = 16;

/**
 * Mesečni pogled: za vsak dan skupna zasedenost, pas zasedenosti po virih in prve rezervacije.
 * Klik na dan odpre dnevni pogled.
 */
export default function MonthView({
    from,
    to,
    date,
    types,
    bookings,
    resources,
    closures,
    occupancy,
    onOpenDay,
}: CalendarProps & { onOpenDay: (day: string) => void }) {
    const days: string[] = [];
    for (let d = parseDate(from); toIsoDate(d) <= to; d = addDays(d, 1)) {
        days.push(toIsoDate(d));
    }
    const month = date.slice(0, 7);
    const todayIso = toIsoDate(new Date());
    // Pas po virih (in tipih s termini), če jih je več in ne preveč
    const columns = Math.max(
        0,
        ...Object.values(occupancy).map((items) => items.length),
    );
    const strip = columns > 1 && columns <= MAX_STRIP_RESOURCES;

    return (
        <div className="space-y-3">
            <div className="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-muted-foreground">
                <span className="flex items-center gap-2">
                    {t('Zasedenost')}
                    <span className="flex items-center gap-1">
                        0 %
                        <span
                            className="h-2 w-24 rounded-sm"
                            style={{
                                background: `linear-gradient(to right, ${loadTint(0)}, ${loadTint(1)})`,
                            }}
                        />
                        100 %
                    </span>
                </span>
                {strip && (
                    <span>
                        {t(
                            'Vsak pas v dnevu je en vir; podrobnosti pokaže kazalec.',
                        )}
                    </span>
                )}
            </div>

            <div className="overflow-x-auto">
                <div className="grid min-w-[720px] grid-cols-7 gap-px overflow-hidden rounded-lg border bg-border">
                    {weekdayNames('short').map((name) => (
                        <div
                            key={name}
                            className="bg-card px-2 py-1.5 text-xs font-medium text-muted-foreground"
                        >
                            {name}
                        </div>
                    ))}

                    {days.map((day) => {
                        const items = bookings.filter((b) =>
                            touchesDay(b, day),
                        );
                        const loads = occupancy[day] ?? [];
                        const load = loadOf(loads);
                        const closed = closures.some(
                            (c) =>
                                c.resource_id === null &&
                                c.resource_type_id === null &&
                                c.starts_at <= `${day}T00:00` &&
                                c.ends_at >= `${day}T24:00`,
                        );
                        const inMonth = day.slice(0, 7) === month;

                        return (
                            <div
                                key={day}
                                className={cn(
                                    'flex min-h-32 flex-col gap-1.5 bg-card p-1.5',
                                    !inMonth && 'bg-muted/40',
                                )}
                            >
                                <div className="flex items-center justify-between gap-1">
                                    <button
                                        type="button"
                                        onClick={() => onOpenDay(day)}
                                        className={cn(
                                            'flex size-6 items-center justify-center rounded-full text-xs font-semibold tabular-nums hover:bg-accent',
                                            !inMonth && 'text-muted-foreground',
                                            day === todayIso &&
                                                'bg-primary text-primary-foreground hover:bg-primary/90',
                                        )}
                                        aria-label={formatLongDate(day)}
                                    >
                                        {parseDate(day).getDate()}
                                    </button>
                                    {load !== null && (
                                        <span
                                            className="text-[11px] text-muted-foreground tabular-nums"
                                            title={t('Zasedenost dneva')}
                                        >
                                            {percent(load)}
                                        </span>
                                    )}
                                </div>

                                {closed ? (
                                    <p className="rounded bg-muted px-1.5 py-0.5 text-[11px] text-muted-foreground">
                                        {t('Zaprto')}
                                    </p>
                                ) : (
                                    load !== null &&
                                    (strip ? (
                                        <div className="flex h-2 gap-px">
                                            {loads.map((l) => {
                                                const label =
                                                    l.resource_id !== null
                                                        ? resources.find(
                                                              (r) =>
                                                                  r.id ===
                                                                  l.resource_id,
                                                          )?.name
                                                        : types.find(
                                                              (type) =>
                                                                  type.id ===
                                                                  l.type_id,
                                                          )?.name;
                                                const value = loadOf([l]);

                                                return (
                                                    <span
                                                        key={l.key}
                                                        className={cn(
                                                            'flex-1 rounded-[2px]',
                                                            value === null &&
                                                                'bg-[repeating-linear-gradient(135deg,transparent,transparent_2px,rgb(128_128_128/0.3)_2px,rgb(128_128_128/0.3)_3px)]',
                                                        )}
                                                        style={{
                                                            background:
                                                                loadTint(value),
                                                        }}
                                                        title={`${label ?? ''}: ${value === null ? t('zaprto') : percent(value)} · ${l.count}`}
                                                    />
                                                );
                                            })}
                                        </div>
                                    ) : (
                                        <LoadBar load={load} />
                                    ))
                                )}

                                <div className="space-y-0.5">
                                    {items
                                        .slice(0, VISIBLE_BOOKINGS)
                                        .map((b) => (
                                            <Link
                                                key={b.id}
                                                href={show(b.reference)}
                                                className={cn(
                                                    'block truncate rounded border-l-[3px] px-1 py-px text-[11px] hover:bg-accent',
                                                    isDone(b) && 'opacity-60',
                                                    b.status === 'pending' &&
                                                        'border-dashed',
                                                )}
                                                style={{
                                                    borderLeftColor:
                                                        bookingColor(b),
                                                }}
                                                title={`${b.customer_name} · ${b.title}`}
                                            >
                                                <span className="text-muted-foreground tabular-nums">
                                                    {b.starts_at.slice(
                                                        0,
                                                        10,
                                                    ) === day
                                                        ? formatTime(
                                                              b.starts_at,
                                                          )
                                                        : '↔'}
                                                </span>{' '}
                                                {b.customer_name}
                                            </Link>
                                        ))}
                                    {items.length > VISIBLE_BOOKINGS && (
                                        <button
                                            type="button"
                                            onClick={() => onOpenDay(day)}
                                            className="px-1 text-[11px] font-medium text-primary hover:underline"
                                        >
                                            {t('+ še :count', {
                                                count:
                                                    items.length -
                                                    VISIBLE_BOOKINGS,
                                            })}
                                        </button>
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}

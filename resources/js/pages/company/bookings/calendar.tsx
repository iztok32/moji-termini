import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, List } from 'lucide-react';
import DayView from '@/components/calendar/day-view';
import MonthView from '@/components/calendar/month-view';
import type {
    CalendarClosure,
    CalendarProps as Props,
    CalendarView,
} from '@/components/calendar/types';
import { bookingColor as color, isDone } from '@/components/calendar/types';
import Heading from '@/components/heading';
import { selectClass } from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import {
    addDays,
    formatDate,
    formatLongDate,
    formatMonth,
    formatTime,
    parseDate,
    toIsoDate,
} from '@/lib/dates';
import { cn } from '@/lib/utils';
import { calendar, index, show } from '@/routes/company/bookings';
import { t, lt } from '@/lib/i18n';

const TIMELINE_DAYS = 14;

const VIEWS: { value: CalendarView; label: string }[] = [
    { value: 'day', label: lt('Dan') },
    { value: 'week', label: lt('Teden') },
    { value: 'month', label: lt('Mesec') },
    { value: 'timeline', label: lt('Po virih') },
];

function capitalize(text: string): string {
    return text.charAt(0).toLocaleUpperCase() + text.slice(1);
}

/** Datum sosednjega obdobja (nazaj -1, naprej +1). */
function shift(view: CalendarView, from: string, date: string, dir: 1 | -1) {
    if (view === 'month') {
        const d = parseDate(date);

        return toIsoDate(new Date(d.getFullYear(), d.getMonth() + dir, 1));
    }

    const step = view === 'day' ? 1 : view === 'week' ? 7 : TIMELINE_DAYS;

    return toIsoDate(addDays(parseDate(from), dir * step));
}

/** Koledar: dan po virih, teden po dnevih, mesec z zasedenostjo ali časovnica po virih (14 dni). */
export default function BookingsCalendar(props: Props) {
    const { view, from, date, type_id, types } = props;

    const go = (
        params: Partial<{ view: string; date: string; type: number | null }>,
    ) => {
        const query = { view, date, type: type_id, ...params };
        router.get(
            calendar.url(),
            Object.fromEntries(
                Object.entries(query).filter(([, v]) => v !== null && v !== ''),
            ) as Record<string, string | number>,
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={t('Koledar')} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={t('Koledar')}
                        description={t(
                            'Rezervacije (čakajoče, potrjene in izvedene), zasedenost virov in zaprtja.',
                        )}
                    />
                    <div className="flex gap-2">
                        <div className="flex rounded-md border p-0.5">
                            {VIEWS.map((v) => (
                                <button
                                    key={v.value}
                                    type="button"
                                    onClick={() => go({ view: v.value })}
                                    aria-pressed={v.value === view}
                                    className={cn(
                                        'rounded px-3 py-1 text-sm',
                                        v.value === view
                                            ? 'bg-primary text-primary-foreground'
                                            : 'hover:bg-accent',
                                    )}
                                >
                                    {t(v.label)}
                                </button>
                            ))}
                        </div>
                        <Button variant="outline" asChild>
                            <Link href={index()}>
                                <List />
                                {t('Seznam')}
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        variant="outline"
                        size="icon"
                        onClick={() =>
                            go({ date: shift(view, from, date, -1) })
                        }
                        aria-label={t('Nazaj')}
                    >
                        <ChevronLeft className="size-4" />
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() => go({ date: toIsoDate(new Date()) })}
                    >
                        {t('Danes')}
                    </Button>
                    <Button
                        variant="outline"
                        size="icon"
                        onClick={() => go({ date: shift(view, from, date, 1) })}
                        aria-label={t('Naprej')}
                    >
                        <ChevronRight className="size-4" />
                    </Button>
                    <span className="px-2 text-sm font-medium">
                        {view === 'day'
                            ? formatLongDate(date)
                            : view === 'month'
                              ? capitalize(formatMonth(parseDate(date)))
                              : `${formatDate(props.from)} – ${formatDate(props.to)}`}
                    </span>
                    <select
                        className={cn(selectClass, 'ml-auto w-auto')}
                        value={type_id ?? ''}
                        onChange={(e) =>
                            go({
                                type: e.target.value
                                    ? Number(e.target.value)
                                    : null,
                            })
                        }
                        aria-label={t('Ponudba')}
                    >
                        <option value="">{t('Vsa ponudba')}</option>
                        {types.map((item) => (
                            <option key={item.id} value={item.id}>
                                {item.name}
                            </option>
                        ))}
                    </select>
                </div>

                {view === 'day' && <DayView {...props} />}
                {view === 'week' && (
                    <WeekView
                        {...props}
                        onOpenDay={(day) => go({ view: 'day', date: day })}
                    />
                )}
                {view === 'month' && (
                    <MonthView
                        {...props}
                        onOpenDay={(day) => go({ view: 'day', date: day })}
                    />
                )}
                {view === 'timeline' && <TimelineView {...props} />}
            </div>
        </>
    );
}

BookingsCalendar.layout = {
    breadcrumbs: [
        { title: lt('Rezervacije'), href: index() },
        { title: lt('Koledar'), href: calendar() },
    ],
};

function WeekView({
    from,
    bookings,
    closures,
    onOpenDay,
}: Props & { onOpenDay: (day: string) => void }) {
    const days = Array.from({ length: 7 }, (_, i) =>
        toIsoDate(addDays(parseDate(from), i)),
    );
    const todayIso = toIsoDate(new Date());

    return (
        <div className="grid gap-2 md:grid-cols-7">
            {days.map((day) => {
                // Rezervacija, ki se konča ob polnoči, ne sega v naslednji dan
                const items = bookings.filter(
                    (b) =>
                        b.starts_at.slice(0, 10) <= day &&
                        b.ends_at.slice(0, 10) >= day &&
                        !(
                            b.ends_at.slice(0, 10) === day &&
                            b.ends_at.slice(11) === '00:00' &&
                            b.starts_at.slice(0, 10) !== day
                        ),
                );
                const closed = closures.filter(
                    (c) =>
                        c.starts_at.slice(0, 10) <= day &&
                        c.ends_at > `${day}T00:00`,
                );

                return (
                    <div
                        key={day}
                        className={cn(
                            'min-h-32 rounded-lg border bg-card p-2',
                            day === todayIso && 'border-primary',
                        )}
                    >
                        <button
                            type="button"
                            onClick={() => onOpenDay(day)}
                            className={cn(
                                'mb-2 block text-xs font-semibold hover:underline',
                                day === todayIso
                                    ? 'text-primary'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {formatDate(day, {
                                weekday: 'short',
                                day: 'numeric',
                                month: 'numeric',
                                year: undefined,
                            })}
                        </button>
                        <div className="space-y-1.5">
                            {closed.map((c) => (
                                <p
                                    key={c.id}
                                    className="rounded bg-muted px-1.5 py-1 text-[11px] text-muted-foreground"
                                >
                                    {t('Zaprto ·')} {c.scope}
                                    {c.reason ? `: ${c.reason}` : ''}
                                </p>
                            ))}
                            {items.map((b) => {
                                const multiDay =
                                    b.starts_at.slice(0, 10) !==
                                    b.ends_at.slice(0, 10);

                                return (
                                    <Link
                                        key={b.id}
                                        href={show(b.reference)}
                                        className={cn(
                                            'block rounded border-l-4 bg-muted/50 px-1.5 py-1 text-xs hover:bg-accent',
                                            isDone(b) && 'opacity-60',
                                            b.status === 'pending' &&
                                                'border-dashed',
                                        )}
                                        style={{ borderLeftColor: color(b) }}
                                    >
                                        <span className="block font-medium tabular-nums">
                                            {multiDay
                                                ? b.starts_at.slice(0, 10) ===
                                                  day
                                                    ? `→ ${formatTime(b.starts_at)}`
                                                    : b.ends_at.slice(0, 10) ===
                                                        day
                                                      ? `${formatTime(b.ends_at)} →`
                                                      : '↔'
                                                : `${formatTime(b.starts_at)}–${formatTime(b.ends_at)}`}
                                        </span>
                                        <span className="block truncate">
                                            {b.customer_name}
                                        </span>
                                        <span className="block truncate text-muted-foreground">
                                            {b.resource?.name ??
                                                b.service?.name ??
                                                b.timeslot?.name ??
                                                b.type?.name}
                                        </span>
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                );
            })}
        </div>
    );
}

function TimelineView({ from, bookings, resources, closures }: Props) {
    const days = Array.from({ length: TIMELINE_DAYS }, (_, i) =>
        toIsoDate(addDays(parseDate(from), i)),
    );
    const start = parseDate(from).getTime();
    const span = TIMELINE_DAYS * 86400000;
    const pos = (iso: string) => {
        const [d, time = '00:00'] = iso.split('T');
        const [h, m] = time.split(':').map(Number);

        return (
            ((parseDate(d).getTime() + (h * 60 + m) * 60000 - start) / span) *
            100
        );
    };
    const todayIso = toIsoDate(new Date());
    const columns = {
        gridTemplateColumns: `repeat(${TIMELINE_DAYS}, minmax(0, 1fr))`,
    };

    const unassigned = bookings.filter((b) => !b.resource);
    const rows = [
        ...resources.map((r) => ({
            key: `r${r.id}`,
            label: r.name,
            sub: r.type,
            items: bookings.filter((b) => b.resource?.id === r.id),
            // Zaprtje vira, njegovega tipa ali celotnega podjetja
            closures: closures.filter(
                (c) =>
                    c.resource_id === r.id ||
                    (c.resource_id === null &&
                        (c.resource_type_id === null ||
                            c.resource_type_id === r.type_id)),
            ),
        })),
        ...(unassigned.length
            ? [
                  {
                      key: 'none',
                      label: t('Brez vira'),
                      sub: null,
                      items: unassigned,
                      closures: [] as CalendarClosure[],
                  },
              ]
            : []),
    ];

    return (
        <div className="overflow-x-auto rounded-lg border bg-card">
            <div className="min-w-[900px]">
                <div className="grid grid-cols-[180px_1fr] border-b text-xs text-muted-foreground">
                    <div className="p-2" />
                    <div className="grid" style={columns}>
                        {days.map((d) => (
                            <div
                                key={d}
                                className={cn(
                                    'border-l p-1 text-center',
                                    d === todayIso &&
                                        'bg-primary/10 font-semibold text-primary',
                                )}
                            >
                                {formatDate(d, {
                                    weekday: 'short',
                                    day: 'numeric',
                                    month: undefined,
                                    year: undefined,
                                })}
                            </div>
                        ))}
                    </div>
                </div>
                {rows.map((row) => (
                    <div
                        key={row.key}
                        className="grid grid-cols-[180px_1fr] border-b last:border-b-0"
                    >
                        <div className="truncate p-2 text-sm">
                            <span className="font-medium">{row.label}</span>
                            {row.sub && (
                                <span className="block truncate text-xs text-muted-foreground">
                                    {row.sub}
                                </span>
                            )}
                        </div>
                        <div className="relative h-12">
                            <div
                                className="absolute inset-0 grid"
                                style={columns}
                            >
                                {days.map((d) => (
                                    <div key={d} className="border-l" />
                                ))}
                            </div>
                            {row.closures.map((c) => {
                                const left = Math.max(0, pos(c.starts_at));
                                const right = Math.min(100, pos(c.ends_at));

                                return (
                                    right > left && (
                                        <div
                                            key={`c${c.id}`}
                                            title={c.reason ?? t('Zaprto')}
                                            className="absolute inset-y-1 rounded bg-[repeating-linear-gradient(45deg,transparent,transparent_4px,rgb(128_128_128/0.2)_4px,rgb(128_128_128/0.2)_8px)]"
                                            style={{
                                                left: `${left}%`,
                                                width: `${right - left}%`,
                                            }}
                                        />
                                    )
                                );
                            })}
                            {row.items.map((b) => {
                                const left = Math.max(0, pos(b.starts_at));
                                const right = Math.min(100, pos(b.ends_at));

                                if (right <= left) {
                                    return null;
                                }

                                return (
                                    <Link
                                        key={b.id}
                                        href={show(b.reference)}
                                        title={`${b.customer_name} · ${b.title}`}
                                        className={cn(
                                            'absolute inset-y-2 truncate overflow-hidden rounded px-1.5 text-[11px] leading-8 text-white shadow-sm hover:brightness-110',
                                            isDone(b) && 'opacity-60',
                                            b.status === 'pending' &&
                                                'opacity-70 ring-2 ring-amber-400',
                                        )}
                                        style={{
                                            left: `${left}%`,
                                            width: `max(${right - left}%, 6px)`,
                                            background: color(b),
                                        }}
                                    >
                                        {b.customer_name}
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                ))}
                {rows.length === 0 && (
                    <p className="p-6 text-center text-sm text-muted-foreground">
                        {t('Ni virov.')}
                    </p>
                )}
            </div>
        </div>
    );
}

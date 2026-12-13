import { Link } from '@inertiajs/react';
import { LoadBar } from '@/components/calendar/load-bar';
import type {
    CalendarClosure,
    CalendarProps,
    CalendarSession,
    ResourceLoad,
} from '@/components/calendar/types';
import {
    bookingColor,
    isDone,
    loadOf,
    percent,
    touchesDay,
} from '@/components/calendar/types';
import { formatTime, minutesOf, plural, timeOf } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/company/bookings';
import type { Booking } from '@/types/booking';

const HOUR_PX = 56;

type Column = {
    key: string;
    label: string;
    sub: string | null;
    color: string | null;
    /** Odprti del dneva; zunaj njega je stolpec osenčen */
    windows: [string, string][];
    load: ResourceLoad[];
    bookings: Booking[];
    closures: CalendarClosure[];
    sessions: CalendarSession[];
};

const ALL_DAY: [string, string][] = [['00:00', '24:00']];

/** Minute od polnoči dneva (začetek pred dnem = 0, konec po dnevu = 1440). */
function minutesInDay(iso: string, day: string): number {
    const date = iso.slice(0, 10);

    if (date < day) {
        return 0;
    }

    if (date > day) {
        return 1440;
    }

    return minutesOf(iso.slice(11, 16));
}

/**
 * Razporedi prekrivajoče se rezervacije v stolpce (pasove): vsaka dobi svoj pas in
 * število pasov svoje skupine, da se v stolpcu vira ne prekrivajo.
 */
function lanes(
    items: { start: number; end: number }[],
): { lane: number; lanes: number }[] {
    const order = items
        .map((item, index) => ({ ...item, index }))
        .sort((a, b) => a.start - b.start || b.end - a.end);
    const result: { lane: number; lanes: number }[] = [];
    let group: number[] = [];
    let laneEnds: number[] = [];
    let groupEnd = -1;

    const close = () => {
        group.forEach((i) => (result[i].lanes = laneEnds.length));
        group = [];
        laneEnds = [];
    };

    for (const item of order) {
        if (item.start >= groupEnd) {
            close();
        }

        let lane = laneEnds.findIndex((end) => end <= item.start);
        if (lane === -1) {
            lane = laneEnds.length;
            laneEnds.push(item.end);
        } else {
            laneEnds[lane] = item.end;
        }

        result[item.index] = { lane, lanes: 1 };
        group.push(item.index);
        groupEnd = Math.max(groupEnd, item.end);
    }
    close();

    return result;
}

/** Dnevni pogled: stolpec za vsak vir, ure navpično, delovni čas in zasedenost v glavi. */
export default function DayView({
    date,
    types,
    bookings,
    resources,
    closures,
    occupancy,
    sessions,
}: CalendarProps) {
    const day = date;
    const items = bookings.filter((b) => touchesDay(b, day));
    const loads = occupancy[day] ?? [];
    // Tipi s termini dobijo svoj stolpec z izvedbami terminov (prijave so v njih)
    const sessionTypes = types.filter((type) =>
        sessions.some((s) => s.type_id === type.id),
    );
    const unassigned = items.filter(
        (b) =>
            !b.resource &&
            !(
                b.timeslot &&
                sessionTypes.some((type) => type.id === b.type?.id)
            ),
    );

    const columns: Column[] = [
        ...resources.map((r) => ({
            key: `r${r.id}`,
            label: r.name,
            sub: r.type,
            color: r.color,
            windows: r.windows,
            load: loads.filter((l) => l.key === `r${r.id}`),
            bookings: items.filter((b) => b.resource?.id === r.id),
            closures: closures.filter(
                (c) =>
                    c.resource_id === r.id ||
                    (c.resource_id === null &&
                        (c.resource_type_id === null ||
                            c.resource_type_id === r.type_id)),
            ),
            sessions: [],
        })),
        ...sessionTypes.map((type) => ({
            key: `t${type.id}`,
            label: type.name,
            sub: t('Termini'),
            color: type.color,
            windows: ALL_DAY,
            load: loads.filter((l) => l.key === `t${type.id}`),
            bookings: [],
            closures: [],
            sessions: sessions.filter((s) => s.type_id === type.id),
        })),
        ...(unassigned.length
            ? [
                  {
                      key: 'none',
                      label: t('Brez vira'),
                      sub: null,
                      color: null,
                      windows: ALL_DAY,
                      load: [],
                      bookings: unassigned,
                      closures: [],
                      sessions: [],
                  },
              ]
            : []),
    ];

    // Prikazane ure: delovni čas (brez celodnevnih nočitev) in rezervacije, privzeto 8–18
    const edges: number[] = [];
    resources.forEach((r) =>
        r.windows
            .filter(([s, e]) => !(s === '00:00' && e === '24:00'))
            .forEach(([s, e]) => edges.push(minutesOf(s), minutesOf(e))),
    );
    sessions.forEach((s) =>
        edges.push(
            minutesInDay(s.starts_at, day),
            minutesInDay(s.ends_at, day),
        ),
    );
    items
        .filter((b) => b.starts_at.slice(0, 10) === b.ends_at.slice(0, 10))
        .forEach((b) =>
            edges.push(
                minutesInDay(b.starts_at, day),
                minutesInDay(b.ends_at, day),
            ),
        );
    const startMin = edges.length
        ? Math.floor(Math.min(...edges) / 60) * 60
        : 8 * 60;
    const endMin = edges.length
        ? Math.max(startMin + 60, Math.ceil(Math.max(...edges) / 60) * 60)
        : 18 * 60;
    const span = endMin - startMin;
    const height = (span / 60) * HOUR_PX;
    const y = (minutes: number) =>
        ((Math.min(endMin, Math.max(startMin, minutes)) - startMin) / 60) *
        HOUR_PX;
    const hours = Array.from(
        { length: span / 60 },
        (_, i) => startMin + i * 60,
    );

    const now = new Date();
    const nowMin = now.getHours() * 60 + now.getMinutes();
    const isToday =
        day ===
        `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;

    const template = {
        gridTemplateColumns: `3.5rem repeat(${columns.length}, minmax(9rem, 1fr))`,
    };
    const dayLoad = loadOf(loads);

    if (columns.length === 0) {
        return (
            <p className="rounded-lg border bg-card p-6 text-center text-sm text-muted-foreground">
                {t('Ni virov.')}
            </p>
        );
    }

    return (
        <div className="space-y-3">
            <p className="text-sm text-muted-foreground">
                {plural(
                    items.length,
                    'rezervacija|rezervaciji|rezervacije|rezervacij',
                )}
                {dayLoad !== null &&
                    ` · ${t('zasedenost :value', { value: percent(dayLoad) })}`}
            </p>

            <div className="overflow-x-auto rounded-lg border bg-card">
                <div className="min-w-fit">
                    {/* Glava: vir, zasedenost, število rezervacij */}
                    <div
                        className="sticky top-0 z-20 grid border-b bg-card"
                        style={template}
                    >
                        <div />
                        {columns.map((col) => {
                            const value = loadOf(col.load);
                            const count = col.sessions.length
                                ? col.sessions.reduce(
                                      (sum, s) => sum + s.count,
                                      0,
                                  )
                                : col.bookings.length;

                            return (
                                <div
                                    key={col.key}
                                    className="min-w-0 border-l p-2"
                                    title={t(':name: zasedenost :value', {
                                        name: col.label,
                                        value: percent(value),
                                    })}
                                >
                                    <div className="flex items-center gap-1.5">
                                        {col.color && (
                                            <span
                                                className="size-2.5 shrink-0 rounded-full"
                                                style={{
                                                    background: col.color,
                                                }}
                                            />
                                        )}
                                        <span className="truncate text-sm font-medium">
                                            {col.label}
                                        </span>
                                    </div>
                                    {col.sub && (
                                        <p className="truncate text-xs text-muted-foreground">
                                            {col.sub}
                                        </p>
                                    )}
                                    <div className="mt-1.5 flex items-center gap-2 text-xs text-muted-foreground tabular-nums">
                                        <LoadBar
                                            load={value}
                                            className="flex-1"
                                        />
                                        <span className="w-10 text-right">
                                            {percent(value)}
                                        </span>
                                    </div>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        {plural(
                                            count,
                                            'rezervacija|rezervaciji|rezervacije|rezervacij',
                                        )}
                                    </p>
                                </div>
                            );
                        })}
                    </div>

                    {/* Telo: ure in stolpci virov */}
                    <div className="relative grid" style={template}>
                        <div className="relative" style={{ height }}>
                            {hours.map((h) => (
                                <span
                                    key={h}
                                    className="absolute right-2 -translate-y-1/2 text-[11px] text-muted-foreground tabular-nums first:translate-y-0"
                                    style={{ top: y(h) }}
                                >
                                    {timeOf(h)}
                                </span>
                            ))}
                        </div>

                        {columns.map((col) => (
                            <DayColumn
                                key={col.key}
                                column={col}
                                day={day}
                                height={height}
                                hours={hours}
                                y={y}
                            />
                        ))}

                        {isToday && nowMin >= startMin && nowMin <= endMin && (
                            <div
                                className="pointer-events-none absolute right-0 left-14 z-10 border-t-2 border-red-500"
                                style={{ top: y(nowMin) }}
                                aria-hidden
                            />
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}

function DayColumn({
    column,
    day,
    height,
    hours,
    y,
}: {
    column: Column;
    day: string;
    height: number;
    hours: number[];
    y: (minutes: number) => number;
}) {
    const spans = column.bookings.map((b) => ({
        start: minutesInDay(b.starts_at, day),
        end: Math.max(
            minutesInDay(b.ends_at, day),
            minutesInDay(b.starts_at, day) + 15,
        ),
    }));
    const placed = lanes(spans);

    return (
        <div
            className="relative border-l bg-[repeating-linear-gradient(135deg,transparent,transparent_6px,rgb(128_128_128/0.08)_6px,rgb(128_128_128/0.08)_12px)]"
            style={{ height }}
        >
            {/* Vir brez delovnega časa ta dan je ves dan zaprt (osenčen) */}
            {column.windows.map(([s, e]) => (
                <div
                    key={s}
                    className="absolute inset-x-0 bg-card"
                    style={{
                        top: y(minutesOf(s)),
                        height: y(minutesOf(e)) - y(minutesOf(s)),
                    }}
                />
            ))}
            {hours.map((h) => (
                <div
                    key={h}
                    className="absolute inset-x-0 border-t border-border/60"
                    style={{ top: y(h) }}
                />
            ))}
            {column.closures.map((c) => {
                const top = y(minutesInDay(c.starts_at, day));
                const bottom = y(minutesInDay(c.ends_at, day));

                return (
                    bottom > top && (
                        <div
                            key={`c${c.id}`}
                            className="absolute inset-x-0.5 overflow-hidden rounded bg-[repeating-linear-gradient(45deg,transparent,transparent_4px,rgb(128_128_128/0.25)_4px,rgb(128_128_128/0.25)_8px)] p-1 text-[11px] text-muted-foreground"
                            style={{ top, height: bottom - top }}
                            title={c.reason ?? t('Zaprto')}
                        >
                            {t('Zaprto')}
                            {c.reason ? `: ${c.reason}` : ''}
                        </div>
                    )
                );
            })}
            {column.bookings.map((b, i) => {
                const top = y(spans[i].start);
                const blockHeight = Math.max(18, y(spans[i].end) - top);
                const { lane, lanes: count } = placed[i];
                const tone = bookingColor(b);

                return (
                    <Link
                        key={b.id}
                        href={show(b.reference)}
                        title={`${formatTime(b.starts_at)}–${formatTime(b.ends_at)} · ${b.customer_name} · ${b.title}`}
                        className={cn(
                            'absolute z-[1] overflow-hidden rounded-md border-l-4 px-1.5 py-0.5 text-[11px] leading-tight shadow-sm ring-1 ring-black/5 hover:z-[2] hover:brightness-95 dark:ring-white/10 dark:hover:brightness-125',
                            isDone(b) && 'opacity-60',
                            b.status === 'pending' &&
                                'border-dashed outline-1 outline-amber-400 outline-dashed',
                        )}
                        style={{
                            top: top + 1,
                            height: blockHeight - 2,
                            left: `calc(${(lane / count) * 100}% + 2px)`,
                            width: `calc(${100 / count}% - 4px)`,
                            borderLeftColor: tone,
                            background: `color-mix(in oklab, ${tone} 16%, var(--card))`,
                        }}
                    >
                        <span className="block font-medium tabular-nums">
                            {b.starts_at.slice(0, 10) === day
                                ? formatTime(b.starts_at)
                                : '←'}
                            –
                            {b.ends_at.slice(0, 10) === day
                                ? formatTime(b.ends_at)
                                : '→'}
                        </span>
                        <span className="block truncate">
                            {b.customer_name}
                        </span>
                        {blockHeight > 44 && (
                            <span className="block truncate text-muted-foreground">
                                {b.service?.name ??
                                    b.timeslot?.name ??
                                    b.type?.name}
                                {b.quantity > 1 && ` × ${b.quantity}`}
                            </span>
                        )}
                    </Link>
                );
            })}
            {column.sessions.map((s) => (
                <SessionBlock key={s.key} session={s} day={day} y={y} />
            ))}
        </div>
    );
}

/** Izvedba termina: ime, čas, prijave glede na mesta in merilnik zasedenosti. */
function SessionBlock({
    session,
    day,
    y,
}: {
    session: CalendarSession;
    day: string;
    y: (minutes: number) => number;
}) {
    const top = y(minutesInDay(session.starts_at, day));
    const blockHeight = Math.max(
        22,
        y(minutesInDay(session.ends_at, day)) - top,
    );
    const load = session.capacity
        ? Math.min(1, session.booked / session.capacity)
        : null;
    const seats = session.capacity
        ? `${session.booked} / ${session.capacity}`
        : String(session.booked);

    return (
        <Link
            href={index({
                query: {
                    type: session.type_id,
                    from: day,
                    to: day,
                },
            })}
            title={t(':name: :seats prijav', {
                name: session.name,
                seats,
            })}
            className="absolute inset-x-0.5 z-[1] flex flex-col overflow-hidden rounded-md border bg-card px-1.5 py-0.5 text-[11px] leading-tight shadow-sm hover:bg-accent"
            style={{ top: top + 1, height: blockHeight - 2 }}
        >
            <span className="flex items-baseline justify-between gap-1">
                <span className="truncate font-medium">{session.name}</span>
                <span className="shrink-0 tabular-nums">{seats}</span>
            </span>
            <span className="text-muted-foreground tabular-nums">
                {formatTime(session.starts_at)}–{formatTime(session.ends_at)}
            </span>
            {load !== null && (
                <LoadBar load={load} className="mt-auto mb-0.5" />
            )}
        </Link>
    );
}

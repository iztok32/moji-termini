import type { Booking } from '@/types/booking';

export type CalendarView = 'day' | 'week' | 'month' | 'timeline';

export type CalendarClosure = {
    id: number;
    starts_at: string;
    ends_at: string;
    reason: string | null;
    resource_type_id: number | null;
    resource_id: number | null;
    scope: string;
};

export type CalendarResource = {
    id: number;
    name: string;
    color: string | null;
    type_id: number;
    type: string | null;
    capacity: number;
    /** Delovni čas v dnevnem pogledu, npr. [["08:00", "16:00"]] */
    windows: [string, string][];
};

/**
 * Zasedenost v dnevu: za vir minute odprto (× kapaciteta) in zasedeno,
 * za termine tipa (key "t{id}") mesta in prijave.
 */
export type ResourceLoad = {
    key: string;
    resource_id: number | null;
    type_id: number | null;
    count: number;
    booked: number;
    open: number;
};

/** Izvedba termina (skupinske vadbe) v dnevu. */
export type CalendarSession = {
    key: string;
    timeslot_id: number;
    type_id: number;
    name: string;
    starts_at: string;
    ends_at: string;
    capacity: number | null;
    booked: number;
    count: number;
};

export type CalendarProps = {
    view: CalendarView;
    from: string;
    to: string;
    date: string;
    type_id: number | null;
    types: {
        id: number;
        name: string;
        color: string | null;
        booking_mode: string;
    }[];
    bookings: Booking[];
    resources: CalendarResource[];
    closures: CalendarClosure[];
    occupancy: Record<string, ResourceLoad[]>;
    sessions: CalendarSession[];
};

export function bookingColor(b: Booking): string {
    return b.resource?.color ?? b.type?.color ?? '#3b5bdb';
}

/**
 * Delež zasedenosti 0–1 ali null, če nič ni bilo odprto. Za več virov je povprečje njihovih
 * deležev (minute virov in mesta terminov niso iste enote).
 */
export function loadOf(items: ResourceLoad[]): number | null {
    const ratios = items
        .filter((i) => i.open > 0)
        .map((i) => i.booked / i.open);

    return ratios.length
        ? ratios.reduce((sum, r) => sum + r, 0) / ratios.length
        : null;
}

export function percent(load: number | null): string {
    return load === null ? '–' : `${Math.round(load * 100)} %`;
}

/** Rezervacija sega v dan (konec ob polnoči ne sega v naslednji dan). */
export function touchesDay(b: Booking, day: string): boolean {
    return b.starts_at < `${day}T24:00` && b.ends_at > `${day}T00:00`;
}

/** Izvedena rezervacija (zaključena ali stranka ni prišla) je v koledarju prikazana bledo. */
export function isDone(b: Booking): boolean {
    return b.status === 'completed' || b.status === 'no_show';
}

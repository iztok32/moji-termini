/**
 * Datumi so na strežniku in v vmesniku v lokalnem času podjetja; ISO nizi brez časovnega
 * pasu ("2026-11-24", "2026-11-24T17:00") se zato obravnavajo kot lokalni.
 */

const LOCALE = 'sl-SI';

export function parseDate(value: string): Date {
    const [y, m, d] = value.slice(0, 10).split('-').map(Number);

    return new Date(y, m - 1, d);
}

export function parseDateTime(value: string): Date {
    const [date, time = '00:00'] = value.split('T');
    const d = parseDate(date);
    const [h, min] = time.split(':').map(Number);
    d.setHours(h, min, 0, 0);

    return d;
}

export function toIsoDate(date: Date): string {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');

    return `${y}-${m}-${d}`;
}

export function addDays(date: Date, days: number): Date {
    const d = new Date(date);
    d.setDate(d.getDate() + days);

    return d;
}

export function startOfMonth(date: Date): Date {
    return new Date(date.getFullYear(), date.getMonth(), 1);
}

export function endOfMonth(date: Date): Date {
    return new Date(date.getFullYear(), date.getMonth() + 1, 0);
}

/** Ponedeljek v tednu datuma. */
export function startOfWeek(date: Date): Date {
    const d = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    d.setDate(d.getDate() - ((d.getDay() + 6) % 7));

    return d;
}

export function daysBetween(from: string, to: string): number {
    return Math.round(
        (parseDate(to).getTime() - parseDate(from).getTime()) / 86400000,
    );
}

export function minutesOf(time: string): number {
    const [h, m] = time.split(':').map(Number);

    return h * 60 + m;
}

export function timeOf(minutes: number): string {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;

    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
}

export function formatDate(
    value: string | Date,
    options: Intl.DateTimeFormatOptions = {},
): string {
    const date =
        typeof value === 'string'
            ? value.includes('T')
                ? parseDateTime(value)
                : parseDate(value)
            : value;

    return new Intl.DateTimeFormat(LOCALE, {
        day: 'numeric',
        month: 'numeric',
        year: 'numeric',
        ...options,
    }).format(date);
}

export function formatLongDate(value: string | Date): string {
    const text = formatDate(value, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    // samo prva črka; CSS capitalize bi povečal tudi ime meseca
    return text.charAt(0).toLocaleUpperCase() + text.slice(1);
}

export function formatTime(value: string): string {
    return value.includes('T')
        ? value.split('T')[1].slice(0, 5)
        : value.slice(0, 5);
}

export function formatMonth(date: Date): string {
    return new Intl.DateTimeFormat(LOCALE, {
        month: 'long',
        year: 'numeric',
    }).format(date);
}

export function weekdayNames(format: 'short' | 'long' = 'short'): string[] {
    // 1. 1. 2024 je ponedeljek
    return Array.from({ length: 7 }, (_, i) =>
        new Intl.DateTimeFormat(LOCALE, { weekday: format }).format(
            new Date(2024, 0, 1 + i),
        ),
    );
}

/** Opis obdobja rezervacije, npr. "tor., 24. 11. 2026, 17:00–18:00". */
export function formatRange(starts: string, ends: string): string {
    if (starts.slice(0, 10) === ends.slice(0, 10)) {
        return `${formatDate(starts, { weekday: 'short' })}, ${formatTime(starts)}–${formatTime(ends)}`;
    }

    return `${formatDate(starts, { weekday: 'short' })} ${formatTime(starts)} – ${formatDate(ends, { weekday: 'short' })} ${formatTime(ends)}`;
}

/** Slovenska množina: 1 noč, 2 noči, 3 noči, 5 noči … */
export function plural(
    count: number,
    forms: [one: string, two: string, few: string, many: string],
): string {
    const n = Math.abs(count) % 100;
    const form =
        n === 1
            ? forms[0]
            : n === 2
              ? forms[1]
              : n === 3 || n === 4
                ? forms[2]
                : forms[3];

    return `${count} ${form}`;
}

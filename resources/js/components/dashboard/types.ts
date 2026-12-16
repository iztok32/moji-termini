// Podatki gradnikov nadzorne plošče (App\Dashboard\Widgets\*)

import type { Booking, BookingStatus } from '@/types/booking';

export type LayoutItem = { key: WidgetKey; size: 'full' | 'half' };

export type WidgetKey =
    | 'onboarding'
    | 'stats'
    | 'pending'
    | 'agenda'
    | 'stays'
    | 'sessions'
    | 'hourly'
    | 'trend'
    | 'recent';

export type StatsData = {
    today: number;
    today_remaining: number;
    pending: number;
    week: number;
    revenue: {
        current: number;
        previous: number;
        /** Obdobje tega meseca (1. dan do danes) */
        from: string;
        to: string;
        /** Enako obdobje prejšnjega meseca */
        previous_from: string;
        previous_to: string;
    } | null;
};

export type PendingData = {
    total: number;
    items: Booking[];
    can_edit: boolean;
};

export type RecentData = {
    items: (Booking & { updated_at: string | null })[];
};

export type OnboardingData = {
    steps: {
        key: string;
        label: string;
        hint: string;
        done: boolean;
        href: string;
    }[];
    public_url: string;
};

export type AgendaItem = {
    id: number;
    reference: string;
    starts_at: string;
    ends_at: string;
    service: string | null;
    customer_name: string;
    status: BookingStatus;
    status_label: string;
};

export type AgendaData = {
    date: string;
    is_today: boolean;
    now: string;
    total: number;
    columns: {
        id: number | null;
        name: string;
        color: string | null;
        items: AgendaItem[];
    }[];
};

export type StayItem = {
    id: number;
    reference: string;
    customer_name: string;
    resource: string | null;
    guests: number;
    starts_at: string;
    ends_at: string;
    status: BookingStatus;
};

export type StaysData = {
    counts_days: boolean;
    from: string;
    days: number;
    arrivals: { today: StayItem[]; tomorrow: StayItem[] };
    departures: { today: StayItem[]; tomorrow: StayItem[] };
    occupied_tonight: number;
    guests_tonight: number;
    resources: {
        id: number;
        name: string;
        color: string | null;
        stays: {
            id: number;
            reference: string;
            starts_at: string;
            ends_at: string;
            customer_name: string;
            status: BookingStatus;
        }[];
    }[];
};

export type SessionsData = {
    now: string;
    items: {
        key: string;
        timeslot_id: number;
        type_id: number;
        type_name: string;
        name: string;
        starts_at: string;
        ends_at: string;
        capacity: number | null;
        booked: number;
        count: number;
    }[];
};

export type HourlyData = {
    first_hour: number;
    days: { date: string; cells: (number | null)[] }[];
    resources: number;
    average: number | null;
};

export type TrendData = {
    weeks: { week: string; count: number }[];
    total: number;
};

export type WidgetData = {
    onboarding?: OnboardingData;
    stats?: StatsData;
    pending?: PendingData;
    agenda?: AgendaData;
    stays?: StaysData;
    sessions?: SessionsData;
    hourly?: HourlyData;
    trend?: TrendData;
    recent?: RecentData;
};

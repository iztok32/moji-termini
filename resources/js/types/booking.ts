// Rezervacije (company/bookings/*, company/schedule)

import type {
    Amenity,
    BookingMode,
    Property,
    ResourcePhoto,
    ResourceSelection,
} from '@/types/offer';

export type BookingStatus =
    | 'pending'
    | 'confirmed'
    | 'cancelled'
    | 'rejected'
    | 'completed'
    | 'no_show';

export type Booking = {
    id: number;
    reference: string;
    title: string;
    status: BookingStatus;
    status_label: string;
    starts_at: string;
    ends_at: string;
    quantity: number;
    total_price: number | null;
    notes: string | null;
    customer_name: string;
    customer_email: string;
    customer_phone: string | null;
    created_at: string | null;
    cancelled_at: string | null;
    cancellation_reason: string | null;
    type: {
        id: number;
        name: string;
        slug: string;
        icon: string;
        color: string | null;
        booking_mode: BookingMode;
        resource_label: string;
        nightly_unit: 'night' | 'day';
    } | null;
    resource: { id: number; name: string; color: string | null } | null;
    service: { id: number; name: string } | null;
    timeslot: { id: number; name: string } | null;
    // samo za osebje
    internal_notes?: string | null;
    user?: { id: number; name: string; email: string } | null;
    created_by?: string | null;
    confirmed_at?: string | null;
};

export type HistoryEntry = {
    id: number;
    event: string;
    at: string | null;
    actor: string;
    text: string;
    note: string | null;
};

export type TypeOption = {
    id: number;
    name: string;
    slug: string;
    icon: string;
    color: string | null;
    booking_mode: BookingMode;
    mode_label: string;
    is_active: boolean;
};

/** Tip ponudbe za izbirnik termina. */
export type PickerType = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string;
    color: string | null;
    booking_mode: BookingMode;
    resource_label: string;
    resource_selection: ResourceSelection;
    allow_guests: boolean;
    requires_approval: boolean;
    max_quantity_per_booking: number;
    cancellation_hours: number | null;
    min_advance_minutes: number;
    max_advance_days: number;
    slot_interval_minutes: number;
    min_duration_minutes: number | null;
    max_duration_minutes: number | null;
    nightly_unit: 'night' | 'day';
    check_in_time: string;
    check_out_time: string;
    min_units: number;
    max_units: number | null;
    is_active: boolean;
};

export type PickerResource = {
    id: number;
    name: string;
    /** Navadno besedilo (povzetek) */
    description: string | null;
    /** Očiščen HTML za prikaz */
    description_html: string | null;
    color: string | null;
    price: number | null;
    capacity: number;
    max_guests: number | null;
    properties: Property[];
    amenities: Amenity[];
    photos: ResourcePhoto[];
};

export type PickerService = {
    id: number;
    name: string;
    description: string | null;
    duration_minutes: number;
    price: number | null;
    resource_ids: number[];
};

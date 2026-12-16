// Ponudba: tipi rezervacij in njihova vsebina (company/offer/*)

export type BookingMode = 'timeslot' | 'service' | 'nightly' | 'hourly';

export type ResourceSelection = 'customer' | 'auto' | 'staff';

export type Option = { value: string; label: string };

export type ModeOption = Option & { value: BookingMode; example: string };

export type OfferType = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string;
    color: string | null;
    booking_mode: BookingMode;
    resource_label: string | null;
    resource_label_display: string;
    resource_selection: ResourceSelection;
    allow_guests: boolean;
    requires_approval: boolean;
    min_advance_minutes: number;
    max_advance_days: number;
    cancellation_hours: number | null;
    slot_interval_minutes: number;
    min_duration_minutes: number | null;
    max_duration_minutes: number | null;
    nightly_unit: 'night' | 'day';
    check_in_time: string | null;
    check_out_time: string | null;
    default_check_in: string;
    default_check_out: string;
    min_units: number;
    max_units: number | null;
    max_quantity_per_booking: number;
    is_active: boolean;
};

export type Property = { label: string; value: string };

/** Fotografija vira (WebP na disku public); prva je naslovna. */
export type ResourcePhoto = {
    id: number;
    url: string;
    thumb_url: string;
    width: number;
    height: number;
};

/** Oprema za prikaz: ključ iz kataloga (za ikono) ali null za lastno postavko. */
export type Amenity = { key: string | null; label: string };

export type AmenityOption = { key: string; label: string };

export type OfferResource = {
    id: number;
    name: string;
    /** HTML iz urejevalnika */
    description: string | null;
    color: string | null;
    capacity: number;
    max_guests: number | null;
    price: number | null;
    user_id: number | null;
    properties: Property[];
    /** Ključi iz kataloga ali lastne postavke */
    amenities: string[];
    photos: ResourcePhoto[];
    is_active: boolean;
};

export type OfferService = {
    id: number;
    name: string;
    description: string | null;
    duration_minutes: number;
    buffer_minutes: number;
    price: number | null;
    is_active: boolean;
    resource_ids: number[];
};

export type OfferTimeslot = {
    id: number;
    name: string;
    description: string | null;
    weekdays: number[];
    start_time: string;
    end_time: string;
    valid_from: string | null;
    valid_to: string | null;
    capacity: number | null;
    price: number | null;
    is_active: boolean;
    resource_ids: number[];
    staff_ids: number[];
};

export type WorkingHourRow = {
    resource_id: number | null;
    weekday: number;
    start_time: string;
    end_time: string;
};

export type OfferEditProps = {
    type: OfferType;
    resources: OfferResource[];
    services: OfferService[];
    timeslots: OfferTimeslot[];
    working_hours: WorkingHourRow[];
    staff: { id: number; name: string }[];
    amenity_options: AmenityOption[];
    modes: ModeOption[];
    selections: Option[];
    can: { edit: boolean; delete: boolean; edit_hours: boolean };
};

export const WEEKDAYS: { value: number; short: string; label: string }[] = [
    { value: 1, short: 'Pon', label: 'Ponedeljek' },
    { value: 2, short: 'Tor', label: 'Torek' },
    { value: 3, short: 'Sre', label: 'Sreda' },
    { value: 4, short: 'Čet', label: 'Četrtek' },
    { value: 5, short: 'Pet', label: 'Petek' },
    { value: 6, short: 'Sob', label: 'Sobota' },
    { value: 7, short: 'Ned', label: 'Nedelja' },
];

import type {
    PickerResource,
    PickerService,
    PickerType,
} from '@/types/booking';

/** Izbira v izbirniku: podatki za oddajo in povzetek za prikaz. */
export type Selection = {
    payload: Record<string, string | number | null>;
    summary: {
        lines: string[];
        price: number | null;
    };
};

export type PickerProps = {
    type: PickerType;
    resources: PickerResource[];
    services: PickerService[];
    today: string;
    lastBookableDate: string;
    onChange: (selection: Selection | null) => void;
    /** Naslov za razpoložljivost (osebje ali javna stran). */
    availabilityUrl: string;
    /** Poveča se, ko je treba razpoložljivost ponovno naložiti (npr. po napaki). */
    reloadKey: number;
};

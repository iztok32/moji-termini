import type { LucideIcon } from 'lucide-react';
import {
    BedDouble,
    Bike,
    Briefcase,
    Calendar,
    CalendarClock,
    Car,
    Clock,
    Dumbbell,
    GraduationCap,
    House,
    Moon,
    Music,
    PawPrint,
    Scissors,
    Sparkles,
    Stethoscope,
    Tent,
    Timer,
    Trophy,
    Users,
} from 'lucide-react';
import type { BookingMode } from '@/types/offer';

// Ikone, med katerimi podjetje izbira za tip ponudbe (shranjene po imenu)
export const OFFER_ICONS: Record<string, LucideIcon> = {
    calendar: Calendar,
    users: Users,
    scissors: Scissors,
    sparkles: Sparkles,
    stethoscope: Stethoscope,
    dumbbell: Dumbbell,
    'paw-print': PawPrint,
    car: Car,
    bike: Bike,
    tent: Tent,
    'bed-double': BedDouble,
    house: House,
    trophy: Trophy,
    music: Music,
    briefcase: Briefcase,
    'graduation-cap': GraduationCap,
};

export function offerIcon(name: string | null | undefined): LucideIcon {
    return (name && OFFER_ICONS[name]) || Calendar;
}

export const MODE_ICONS: Record<BookingMode, LucideIcon> = {
    timeslot: CalendarClock,
    service: Timer,
    nightly: Moon,
    hourly: Clock,
};

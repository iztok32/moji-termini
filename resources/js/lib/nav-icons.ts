import type { LucideIcon } from 'lucide-react';
import {
    Blocks,
    Building2,
    Calendar,
    CalendarCheck,
    Circle,
    Clock,
    Contact,
    CreditCard,
    Gauge,
    Globe,
    History,
    LayoutGrid,
    List,
    Package,
    Settings,
    Shield,
    Users,
} from 'lucide-react';

// Ikone, ki jih register modulov (config/modules.php) navaja po imenu
const icons: Record<string, LucideIcon> = {
    blocks: Blocks,
    building: Building2,
    calendar: Calendar,
    'calendar-check': CalendarCheck,
    clock: Clock,
    contact: Contact,
    'credit-card': CreditCard,
    gauge: Gauge,
    globe: Globe,
    history: History,
    'layout-grid': LayoutGrid,
    list: List,
    package: Package,
    settings: Settings,
    shield: Shield,
    users: Users,
};

export function navIcon(name: string): LucideIcon {
    return icons[name] ?? Circle;
}

import type { LucideIcon } from 'lucide-react';
import {
    Building2,
    Calendar,
    Circle,
    Clock,
    Contact,
    CreditCard,
    Globe,
    LayoutGrid,
    List,
    Settings,
    Shield,
    Users,
} from 'lucide-react';

// Ikone, ki jih register modulov (config/modules.php) navaja po imenu
const icons: Record<string, LucideIcon> = {
    building: Building2,
    calendar: Calendar,
    clock: Clock,
    contact: Contact,
    'credit-card': CreditCard,
    globe: Globe,
    'layout-grid': LayoutGrid,
    list: List,
    settings: Settings,
    shield: Shield,
    users: Users,
};

export function navIcon(name: string): LucideIcon {
    return icons[name] ?? Circle;
}

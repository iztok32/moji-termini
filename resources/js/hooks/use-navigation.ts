import { usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { navIcon } from '@/lib/nav-icons';
import type { NavItem } from '@/types';

export type NavSection = {
    key: string;
    label: string;
    items: (NavItem & { icon: LucideIcon })[];
};

/**
 * Meni iz strežnika (izpeljan iz registra modulov in pravic uporabnika).
 */
export function useNavigation(): NavSection[] {
    const { navigation } = usePage().props;

    return (navigation ?? []).map((group) => ({
        key: group.key,
        label: group.label,
        items: group.items.map((item) => ({
            title: item.title,
            href: item.href,
            icon: navIcon(item.icon),
        })),
    }));
}

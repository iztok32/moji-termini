import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
};

/** Element menija, kot ga pošlje strežnik (NavigationBuilder) */
export type ServerNavItem = {
    title: string;
    href: string;
    icon: string;
};

export type NavGroup = {
    key: string;
    label: string;
    items: ServerNavItem[];
};

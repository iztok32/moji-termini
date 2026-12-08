import { usePage } from '@inertiajs/react';
import type { Permission } from '@/types';

/**
 * Pravice v aktivnem podjetju – samo za prikaz (skrivanje gumbov); strežnik vedno preveri sam.
 */
export function usePermission() {
    const { auth } = usePage().props;
    const permissions = auth.permissions ?? [];

    const can = (permission: Permission): boolean =>
        auth.user?.is_superadmin === true || permissions.includes(permission);

    const canAny = (...list: Permission[]): boolean => list.some(can);

    return { can, canAny, permissions };
}

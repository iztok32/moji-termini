import type { Auth } from '@/types/auth';
import type { NavGroup } from '@/types/navigation';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            locale: string;
            locales: Record<string, string>;
            auth: Auth;
            /** Superadmin, ki je prevzel pogled prijavljenega uporabnika */
            impersonator: { name: string } | null;
            navigation: NavGroup[];
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}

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
            navigation: NavGroup[];
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}

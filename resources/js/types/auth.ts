import type { Permission } from '@/types/permissions';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    is_superadmin: boolean;
    current_company_id: number | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type RoleType = 'owner' | 'system' | 'custom';

export type CompanySummary = {
    id: number;
    name: string;
    slug: string;
};

export type ActiveCompany = CompanySummary & {
    plan: 'basic' | 'pro' | 'business';
    role: { id: number; name: string; type: RoleType } | null;
};

export type Auth = {
    user: User;
    /** Aktivno podjetje; null, če uporabnik ni aktiven član nobenega podjetja */
    company: ActiveCompany | null;
    /** Podjetja, med katerimi lahko preklaplja */
    companies: CompanySummary[];
    /** Pravice v aktivnem podjetju */
    permissions: Permission[];
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

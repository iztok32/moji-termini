export type PlanOption = { value: string; label: string };

/** Paket podjetja (cene v centih; null pri omejitvah = neomejeno). */
export type Plan = {
    id: number;
    key: string;
    name: string;
    description: string | null;
    price_monthly: number;
    price_yearly: number | null;
    features: string[];
    modules: string[];
    max_members: number | null;
    max_offers: number | null;
    is_active: boolean;
    is_public: boolean;
    is_featured: boolean;
    sort_order: number;
    companies_count?: number;
};

/** Paket v javnem ceniku. */
export type PublicPlan = Pick<
    Plan,
    | 'key'
    | 'name'
    | 'description'
    | 'price_monthly'
    | 'price_yearly'
    | 'features'
    | 'max_members'
    | 'max_offers'
    | 'is_featured'
>;

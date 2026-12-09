import { Check, Sparkles } from 'lucide-react';
import type { ReactNode } from 'react';
import { formatPrice } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { PublicPlan } from '@/types';

export type Billing = 'monthly' | 'yearly';

/** Ugodnosti paketa: vpisane ugodnosti in omejitve. */
function benefits(plan: PublicPlan): string[] {
    const limit = (value: number | null, one: string, many: string) =>
        value === null
            ? `Neomejeno ${many}`
            : `Do ${value} ${value === 1 ? one : many}`;

    return [
        ...plan.features,
        limit(plan.max_members, 'zaposleni', 'zaposlenih'),
        limit(plan.max_offers, 'ponudba', 'ponudb'),
    ];
}

/** Prihranek letnega plačila v odstotkih glede na 12 mesečnih plačil. */
export function yearlySaving(plan: PublicPlan): number | null {
    if (!plan.price_yearly || plan.price_monthly === 0) {
        return null;
    }

    const saving = Math.round(
        (1 - plan.price_yearly / (plan.price_monthly * 12)) * 100,
    );

    return saving > 0 ? saving : null;
}

/**
 * Kartica paketa za cenik (domača stran) in predogled pri urejanju paketa.
 */
export default function PlanCard({
    plan,
    billing = 'monthly',
    action,
    className,
}: {
    plan: PublicPlan;
    billing?: Billing;
    action?: ReactNode;
    className?: string;
}) {
    const yearly = billing === 'yearly' && plan.price_yearly !== null;
    const price = yearly ? (plan.price_yearly ?? 0) : plan.price_monthly;
    const saving = yearly ? yearlySaving(plan) : null;

    return (
        <div
            className={cn(
                'relative flex flex-col rounded-3xl border bg-card p-7 shadow-sm',
                plan.is_featured &&
                    'border-primary shadow-xl ring-1 ring-primary',
                className,
            )}
        >
            {plan.is_featured && (
                <span className="absolute -top-3 left-1/2 inline-flex -translate-x-1/2 items-center gap-1 rounded-full bg-primary px-3 py-1 text-xs font-medium text-primary-foreground">
                    <Sparkles className="size-3" />
                    Priporočeno
                </span>
            )}

            <h3 className="text-lg font-semibold">
                {plan.name || 'Ime paketa'}
            </h3>
            {plan.description && (
                <p className="mt-1 text-sm text-muted-foreground">
                    {plan.description}
                </p>
            )}

            <div className="mt-6 flex items-baseline gap-1.5">
                {price === 0 ? (
                    <span className="text-4xl font-semibold tracking-tight">
                        Brezplačno
                    </span>
                ) : (
                    <>
                        <span className="text-4xl font-semibold tracking-tight">
                            {formatPrice(price)}
                        </span>
                        <span className="text-sm text-muted-foreground">
                            / {yearly ? 'leto' : 'mesec'}
                        </span>
                    </>
                )}
            </div>
            <div className="mt-1 h-5 text-xs text-muted-foreground">
                {saving !== null && (
                    <span className="font-medium text-emerald-600 dark:text-emerald-400">
                        Prihranek {saving} %
                    </span>
                )}
                {billing === 'yearly' &&
                    plan.price_yearly === null &&
                    price > 0 &&
                    'Samo mesečno plačilo'}
            </div>

            <ul className="mt-6 flex-1 space-y-2.5 text-sm">
                {benefits(plan).map((benefit, i) => (
                    <li key={i} className="flex gap-2.5">
                        <Check className="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <span>{benefit}</span>
                    </li>
                ))}
            </ul>

            {action && <div className="mt-7">{action}</div>}
        </div>
    );
}

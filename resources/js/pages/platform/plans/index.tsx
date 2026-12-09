import { Head, Link } from '@inertiajs/react';
import { Building2, Plus, Sparkles, Users } from 'lucide-react';
import PlanController from '@/actions/App/Http/Controllers/Platform/PlanController';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/format';
import { index as plansIndex } from '@/routes/platform/plans';
import type { Plan } from '@/types';

export default function Plans({ plans }: { plans: Plan[] }) {
    return (
        <>
            <Head title="Paketi" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Paketi"
                        description="Cene, ugodnosti, moduli in omejitve paketov. Javni aktivni paketi so prikazani v ceniku na domači strani."
                    />
                    <Button asChild>
                        <Link href={PlanController.create()}>
                            <Plus />
                            Nov paket
                        </Link>
                    </Button>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {plans.map((plan) => (
                        <Link
                            key={plan.id}
                            href={PlanController.edit(plan.id)}
                            className="group flex flex-col rounded-xl border bg-card p-5 shadow-sm transition-shadow hover:shadow-md"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <div className="flex items-center gap-2 font-semibold">
                                        {plan.name}
                                        {plan.is_featured && (
                                            <Sparkles className="size-4 text-amber-500" />
                                        )}
                                    </div>
                                    <div className="font-mono text-xs text-muted-foreground">
                                        {plan.key}
                                    </div>
                                </div>
                                <div className="text-right">
                                    <div className="font-semibold">
                                        {plan.price_monthly === 0
                                            ? 'Brezplačno'
                                            : `${formatPrice(plan.price_monthly)} / mes.`}
                                    </div>
                                    {plan.price_yearly !== null && (
                                        <div className="text-xs text-muted-foreground">
                                            {formatPrice(plan.price_yearly)} /
                                            leto
                                        </div>
                                    )}
                                </div>
                            </div>

                            <div className="mt-3 flex flex-wrap gap-1.5">
                                {plan.is_active ? (
                                    <Badge variant="secondary">Aktiven</Badge>
                                ) : (
                                    <Badge variant="outline">Neaktiven</Badge>
                                )}
                                {plan.is_public && plan.is_active && (
                                    <Badge variant="secondary">V ceniku</Badge>
                                )}
                            </div>

                            <div className="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                                <span className="inline-flex items-center gap-1.5">
                                    <Building2 className="size-3.5" />
                                    {plan.companies_count ?? 0} podjetij
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <Users className="size-3.5" />
                                    {plan.max_members ?? '∞'} zaposlenih
                                </span>
                                <span>{plan.max_offers ?? '∞'} ponudb</span>
                                <span>{plan.modules.length} modulov</span>
                            </div>
                        </Link>
                    ))}
                </div>
            </div>
        </>
    );
}

Plans.layout = {
    breadcrumbs: [{ title: 'Paketi', href: plansIndex() }],
};

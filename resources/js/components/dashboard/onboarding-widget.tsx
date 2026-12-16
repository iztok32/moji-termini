import { Link } from '@inertiajs/react';
import { Check, Copy, Rocket } from 'lucide-react';
import { toast } from 'sonner';
import type { OnboardingData } from '@/components/dashboard/types';
import WidgetCard from '@/components/dashboard/widget-card';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** Koraki za začetek: prikazani, dokler niso vsi opravljeni. */
export default function OnboardingWidget({ data }: { data: OnboardingData }) {
    const done = data.steps.filter((s) => s.done).length;
    const percent = Math.round((done / data.steps.length) * 100);

    const copy = async () => {
        await navigator.clipboard.writeText(data.public_url);
        toast.success(t('Povezava je kopirana.'));
    };

    return (
        <WidgetCard
            title={t('Prvi koraki')}
            icon={Rocket}
            description={t('Opravljeno :done od :total.', {
                done,
                total: data.steps.length,
            })}
        >
            <div className="mb-4 h-1.5 overflow-hidden rounded-full bg-muted">
                <div
                    className="h-full rounded-full bg-primary transition-all"
                    style={{ width: `${percent}%` }}
                />
            </div>
            <ol className="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                {data.steps.map((step, i) => (
                    <li
                        key={step.key}
                        className={cn(
                            'flex gap-3 rounded-lg border p-3',
                            step.done && 'bg-muted/40',
                        )}
                    >
                        <span
                            className={cn(
                                'flex size-6 shrink-0 items-center justify-center rounded-full border text-xs font-medium',
                                step.done &&
                                    'border-emerald-600 bg-emerald-600 text-white',
                            )}
                        >
                            {step.done ? <Check className="size-3.5" /> : i + 1}
                        </span>
                        <span className="min-w-0 flex-1">
                            <span
                                className={cn(
                                    'block text-sm font-medium',
                                    step.done &&
                                        'text-muted-foreground line-through',
                                )}
                            >
                                {step.label}
                            </span>
                            {!step.done && (
                                <>
                                    <span className="mt-0.5 block text-xs text-muted-foreground">
                                        {step.hint}
                                    </span>
                                    {step.key === 'share' ? (
                                        <span className="mt-2 flex flex-wrap gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                className="h-7"
                                                onClick={copy}
                                            >
                                                <Copy />
                                                {t('Kopiraj povezavo')}
                                            </Button>
                                            <Button
                                                asChild
                                                size="sm"
                                                variant="ghost"
                                                className="h-7"
                                            >
                                                <a
                                                    href={step.href}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                >
                                                    {t('Odpri')}
                                                </a>
                                            </Button>
                                        </span>
                                    ) : (
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                            className="mt-2 h-7"
                                        >
                                            <Link href={step.href}>
                                                {t('Uredi')}
                                            </Link>
                                        </Button>
                                    )}
                                </>
                            )}
                        </span>
                    </li>
                ))}
            </ol>
        </WidgetCard>
    );
}

import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/** Okvir gradnika: naslov z ikono, neobvezna povezava "več" in vsebina. */
export default function WidgetCard({
    title,
    icon: Icon,
    description,
    action,
    className,
    children,
}: {
    title: string;
    icon: LucideIcon;
    description?: ReactNode;
    action?: { label: string; href: string };
    className?: string;
    children: ReactNode;
}) {
    return (
        <section
            className={cn('flex flex-col rounded-xl border bg-card', className)}
        >
            <header className="flex items-start justify-between gap-3 border-b px-4 py-3">
                <div className="min-w-0">
                    <h2 className="flex items-center gap-2 text-sm font-semibold">
                        <Icon className="size-4 text-muted-foreground" />
                        {title}
                    </h2>
                    {description && (
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {action && (
                    <Link
                        href={action.href}
                        className="inline-flex shrink-0 items-center gap-0.5 text-xs font-medium text-muted-foreground hover:text-foreground"
                    >
                        {action.label}
                        <ChevronRight className="size-3.5" />
                    </Link>
                )}
            </header>
            <div className="flex-1 p-4">{children}</div>
        </section>
    );
}

/** Prazno stanje v gradniku. */
export function WidgetEmpty({ children }: { children: ReactNode }) {
    return (
        <p className="py-6 text-center text-sm text-muted-foreground">
            {children}
        </p>
    );
}

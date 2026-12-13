import { CalendarCheck, ShieldCheck } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import AuroraBackground from '@/components/public/aurora-background';
import { AuthVisualFor } from '@/components/public/auth-visuals';
import type { AuthVisual } from '@/components/public/auth-visuals';
import PublicHeader from '@/components/public/public-header';
import type { AuthLayoutProps } from '@/types';
import { lt, t } from '@/lib/i18n';

/**
 * Postavitev strani za prijavo, registracijo in gesla: na levi slika z naslovom, na desni steklena kartica
 * z obrazcem. Stran lahko prek `Page.layout` nastavi ikono, značko, naslov in sliko na levi.
 */
export default function AuthLayout({
    title = '',
    description = '',
    icon: Icon = CalendarCheck,
    badge = lt('Vse rezervacije na enem mestu'),
    headline = lt('Vaši termini, pregledno in brez klicev.'),
    subline = lt(
        'Rezervirajte pri frizerju, na teniškem igrišču ali v apartmaju — in vse imejte v enem koledarju.',
    ),
    visual = 'week',
    children,
}: AuthLayoutProps & {
    icon?: LucideIcon;
    badge?: string;
    headline?: string;
    subline?: string;
    visual?: AuthVisual;
}) {
    return (
        <div className="min-h-svh bg-background">
            <PublicHeader />

            <div className="relative overflow-hidden">
                <AuroraBackground />

                <div className="relative mx-auto grid min-h-[calc(100svh-4rem)] max-w-6xl items-center gap-12 px-4 py-12 lg:grid-cols-[1fr_420px] lg:gap-16">
                    <div className="hidden lg:block">
                        <span className="inline-flex items-center gap-2 rounded-full border bg-card/60 px-3 py-1 text-xs font-medium text-muted-foreground backdrop-blur">
                            <ShieldCheck className="size-3.5 text-emerald-600" />
                            {t(badge)}
                        </span>
                        <h2 className="mt-5 max-w-lg text-4xl leading-tight font-semibold tracking-tight">
                            {t(headline)}
                        </h2>
                        <p className="mt-4 max-w-md text-muted-foreground">
                            {t(subline)}
                        </p>
                        <div className="relative mt-12 max-w-xl pr-6">
                            <AuthVisualFor visual={visual} />
                        </div>
                    </div>

                    <div className="mx-auto w-full max-w-[420px] rounded-3xl border bg-card/75 p-8 shadow-2xl backdrop-blur-xl sm:p-10">
                        <div className="flex flex-col items-center text-center">
                            <span className="flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-primary to-primary/60 text-primary-foreground shadow-lg shadow-primary/25">
                                <Icon className="size-6" />
                            </span>
                            <h1 className="mt-5 text-2xl font-semibold tracking-tight">
                                {t(title)}
                            </h1>
                            {description && (
                                <p className="mt-2 text-sm text-muted-foreground">
                                    {t(description)}
                                </p>
                            )}
                        </div>

                        <div className="mt-8">{children}</div>
                    </div>
                </div>
            </div>
        </div>
    );
}

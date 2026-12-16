import { Link } from '@inertiajs/react';
import { Users } from 'lucide-react';
import type { SessionsData } from '@/components/dashboard/types';
import WidgetCard, { WidgetEmpty } from '@/components/dashboard/widget-card';
import { formatDate, formatTime } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { calendar } from '@/routes/company/bookings';

/** Termini (vadbe, jahanje): naslednje izvedbe s polnostjo. */
export default function SessionsWidget({ data }: { data: SessionsData }) {
    const today = data.now.slice(0, 10);

    return (
        <WidgetCard
            title={t('Naslednji termini')}
            icon={Users}
            action={{ label: t('Koledar'), href: calendar().url }}
        >
            {data.items.length === 0 ? (
                <WidgetEmpty>
                    {t('V naslednjih 7 dneh ni terminov.')}
                </WidgetEmpty>
            ) : (
                <ul className="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                    {data.items.map((s) => {
                        const date = s.starts_at.slice(0, 10);
                        const ratio = s.capacity
                            ? Math.min(1, s.booked / s.capacity)
                            : null;
                        const running =
                            s.starts_at <= data.now && s.ends_at > data.now;

                        return (
                            <li key={s.key}>
                                <Link
                                    href={
                                        calendar({
                                            query: { view: 'day', date },
                                        }).url
                                    }
                                    className={cn(
                                        'block rounded-lg border p-3 transition hover:border-primary/40 hover:bg-accent/40',
                                        running && 'border-primary/60',
                                    )}
                                >
                                    <span className="flex items-baseline justify-between gap-2 text-xs text-muted-foreground">
                                        <span className="tabular-nums">
                                            {date === today
                                                ? t('Danes')
                                                : formatDate(date, {
                                                      weekday: 'short',
                                                      year: undefined,
                                                  })}{' '}
                                            {formatTime(s.starts_at)}–
                                            {formatTime(s.ends_at)}
                                        </span>
                                        {running && (
                                            <span className="font-medium text-primary">
                                                {t('poteka')}
                                            </span>
                                        )}
                                    </span>
                                    <span className="mt-0.5 block truncate text-sm font-medium">
                                        {s.name}
                                    </span>
                                    <span className="block truncate text-xs text-muted-foreground">
                                        {s.type_name}
                                    </span>
                                    <span className="mt-2 flex items-center gap-2">
                                        <span className="h-1.5 flex-1 overflow-hidden rounded-full bg-muted">
                                            <span
                                                className={cn(
                                                    'block h-full rounded-full',
                                                    ratio === 1
                                                        ? 'bg-emerald-600'
                                                        : 'bg-primary',
                                                )}
                                                style={{
                                                    width: `${(ratio ?? 0) * 100}%`,
                                                }}
                                            />
                                        </span>
                                        <span className="text-xs font-medium tabular-nums">
                                            {s.capacity
                                                ? `${s.booked}/${s.capacity}`
                                                : s.booked}
                                        </span>
                                    </span>
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            )}
        </WidgetCard>
    );
}

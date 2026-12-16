import { Link } from '@inertiajs/react';
import { History } from 'lucide-react';
import StatusBadge from '@/components/booking/status-badge';
import type { RecentData } from '@/components/dashboard/types';
import WidgetCard, { WidgetEmpty } from '@/components/dashboard/widget-card';
import { formatRange, parseDateTime } from '@/lib/dates';
import { intlLocale, t } from '@/lib/i18n';
import { index, show } from '@/routes/company/bookings';

/** "Pred 5 min", "pred 3 h", sicer datum. */
function ago(value: string | null): string {
    if (!value) {
        return '';
    }

    const minutes = Math.round(
        (Date.now() - parseDateTime(value).getTime()) / 60000,
    );
    const rtf = new Intl.RelativeTimeFormat(intlLocale(), { numeric: 'auto' });

    if (minutes < 60) {
        return rtf.format(-Math.max(0, minutes), 'minute');
    }

    if (minutes < 24 * 60) {
        return rtf.format(-Math.round(minutes / 60), 'hour');
    }

    return rtf.format(-Math.round(minutes / 1440), 'day');
}

/** Zadnje spremembe rezervacij (nove, potrjene, odpovedane). */
export default function RecentWidget({ data }: { data: RecentData }) {
    return (
        <WidgetCard
            title={t('Nedavno')}
            icon={History}
            action={{ label: t('Vse rezervacije'), href: index().url }}
        >
            {data.items.length === 0 ? (
                <WidgetEmpty>{t('Še ni rezervacij.')}</WidgetEmpty>
            ) : (
                <ul className="-my-2 divide-y">
                    {data.items.map((booking) => (
                        <li key={booking.id}>
                            <Link
                                href={show(booking.reference)}
                                className="flex items-center gap-3 py-2 hover:underline"
                            >
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate text-sm font-medium">
                                        {booking.customer_name}
                                    </span>
                                    <span className="block truncate text-xs text-muted-foreground">
                                        {formatRange(
                                            booking.starts_at,
                                            booking.ends_at,
                                        )}{' '}
                                        · {booking.title}
                                    </span>
                                </span>
                                <span className="flex shrink-0 flex-col items-end gap-1">
                                    <StatusBadge
                                        status={booking.status}
                                        label={booking.status_label}
                                    />
                                    <span className="text-[11px] text-muted-foreground">
                                        {ago(booking.updated_at)}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </WidgetCard>
    );
}

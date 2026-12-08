import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import StatusBadge from '@/components/booking/status-badge';
import { formatPrice } from '@/components/offer/form';
import { formatRange } from '@/lib/dates';
import { offerIcon } from '@/lib/offer-icons';
import { show } from '@/routes/company/bookings';
import type { Booking } from '@/types/booking';

/** Vrstica rezervacije v seznamu za osebje. */
export default function BookingRow({ booking }: { booking: Booking }) {
    const Icon = offerIcon(booking.type?.icon ?? 'calendar');

    return (
        <Link
            href={show(booking.reference)}
            className="flex items-center gap-3 rounded-lg border bg-card p-3 transition hover:border-primary/40 hover:bg-accent/40"
        >
            <span
                className="flex size-10 shrink-0 items-center justify-center rounded-lg"
                style={{
                    background: `${booking.type?.color ?? '#3b5bdb'}1a`,
                    color: booking.type?.color ?? undefined,
                }}
            >
                <Icon className="size-5" />
            </span>
            <span className="min-w-0 flex-1">
                <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span className="truncate font-medium">
                        {booking.customer_name}
                    </span>
                    <StatusBadge
                        status={booking.status}
                        label={booking.status_label}
                    />
                </span>
                <span className="mt-0.5 block truncate text-sm text-muted-foreground">
                    {formatRange(booking.starts_at, booking.ends_at)} ·{' '}
                    {booking.title}
                </span>
            </span>
            <span className="hidden font-mono text-xs text-muted-foreground sm:block">
                {booking.reference}
            </span>
            {booking.total_price !== null && (
                <span className="hidden text-sm font-medium sm:block">
                    {formatPrice(booking.total_price)}
                </span>
            )}
            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
        </Link>
    );
}

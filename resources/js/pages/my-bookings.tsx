import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import StatusBadge from '@/components/booking/status-badge';
import Heading from '@/components/heading';
import { formatPrice } from '@/components/offer/form';
import { formatRange } from '@/lib/dates';
import { offerIcon } from '@/lib/offer-icons';
import { myBookings } from '@/routes';
import { manage } from '@/routes/bookings';
import type { Booking } from '@/types/booking';
import { t, lt } from '@/lib/i18n';

type MyBooking = Booking & { company: { name: string; slug: string } | null };

/** Rezervacije prijavljenega uporabnika pri vseh podjetjih. */
export default function MyBookings({
    upcoming,
    past,
}: {
    upcoming: MyBooking[];
    past: MyBooking[];
}) {
    return (
        <>
            <Head title={t('Moje rezervacije')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('Moje rezervacije')}
                    description={t(
                        'Rezervacije, ki ste jih oddali kot stranka.',
                    )}
                />

                <section className="space-y-2">
                    <h2 className="text-base font-semibold">
                        {t('Prihajajoče')}
                    </h2>
                    {upcoming.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {t('Nimate prihajajočih rezervacij.')}
                        </p>
                    ) : (
                        upcoming.map((b) => <Row key={b.id} booking={b} />)
                    )}
                </section>

                {past.length > 0 && (
                    <section className="space-y-2">
                        <h2 className="text-base font-semibold">
                            {t('Pretekle')}
                        </h2>
                        {past.map((b) => (
                            <Row key={b.id} booking={b} />
                        ))}
                    </section>
                )}
            </div>
        </>
    );
}

MyBookings.layout = {
    breadcrumbs: [{ title: lt('Moje rezervacije'), href: myBookings() }],
};

function Row({ booking }: { booking: MyBooking }) {
    const Icon = offerIcon(booking.type?.icon ?? 'calendar');

    return (
        <Link
            href={manage(booking.reference)}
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
                        {booking.title}
                    </span>
                    <StatusBadge
                        status={booking.status}
                        label={booking.status_label}
                    />
                </span>
                <span className="mt-0.5 block truncate text-sm text-muted-foreground">
                    {formatRange(booking.starts_at, booking.ends_at)}
                    {booking.company && ` · ${booking.company.name}`}
                </span>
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

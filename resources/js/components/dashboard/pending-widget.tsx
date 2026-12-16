import { Link, router } from '@inertiajs/react';
import { Check, Hourglass, X } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import BookingController from '@/actions/App/Http/Controllers/Company/BookingController';
import type { PendingData } from '@/components/dashboard/types';
import WidgetCard, { WidgetEmpty } from '@/components/dashboard/widget-card';
import { formatPrice } from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import { formatRange } from '@/lib/dates';
import { firstError } from '@/lib/format';
import { t } from '@/lib/i18n';
import { index, show } from '@/routes/company/bookings';
import type { Booking } from '@/types/booking';

/** Rezervacije, ki čakajo na potrditev: potrdi ali zavrni neposredno s plošče. */
export default function PendingWidget({ data }: { data: PendingData }) {
    const [busy, setBusy] = useState<number | null>(null);

    const decide = (booking: Booking, status: 'confirmed' | 'rejected') => {
        let reason: string | null = null;

        if (status === 'rejected') {
            reason = window.prompt(
                t('Zavrnem rezervacijo :reference? Razlog (neobvezno):', {
                    reference: booking.reference,
                }),
            );

            if (reason === null) {
                return;
            }
        }

        router.post(
            BookingController.status(booking.reference).url,
            { status, reason: reason || null },
            {
                preserveScroll: true,
                // Osveži samo gradnike (podatke plošče)
                only: ['widgets'],
                onStart: () => setBusy(booking.id),
                onFinish: () => setBusy(null),
                onError: (errors) => toast.error(firstError(errors)),
            },
        );
    };

    return (
        <WidgetCard
            title={t('Čaka na potrditev')}
            icon={Hourglass}
            description={
                data.total > data.items.length
                    ? t('Prikazanih :shown od :total.', {
                          shown: data.items.length,
                          total: data.total,
                      })
                    : undefined
            }
            action={{
                label: t('Vse'),
                href: index({ query: { status: 'pending' } }).url,
            }}
        >
            {data.items.length === 0 ? (
                <WidgetEmpty>{t('Nobena rezervacija ne čaka.')}</WidgetEmpty>
            ) : (
                <ul className="-my-2 divide-y">
                    {data.items.map((booking) => (
                        <li
                            key={booking.id}
                            className="flex items-center gap-3 py-2"
                        >
                            <Link
                                href={show(booking.reference)}
                                className="min-w-0 flex-1 hover:underline"
                            >
                                <span className="block truncate text-sm font-medium">
                                    {booking.customer_name}
                                    {booking.total_price !== null && (
                                        <span className="ml-2 font-normal text-muted-foreground">
                                            {formatPrice(booking.total_price)}
                                        </span>
                                    )}
                                </span>
                                <span className="block truncate text-xs text-muted-foreground">
                                    {formatRange(
                                        booking.starts_at,
                                        booking.ends_at,
                                    )}{' '}
                                    · {booking.title}
                                </span>
                            </Link>
                            {data.can_edit && (
                                <span className="flex shrink-0 gap-1">
                                    <Button
                                        size="icon"
                                        variant="outline"
                                        className="size-8 text-emerald-700 dark:text-emerald-400"
                                        aria-label={t('Potrdi')}
                                        title={t('Potrdi')}
                                        disabled={busy === booking.id}
                                        onClick={() =>
                                            decide(booking, 'confirmed')
                                        }
                                    >
                                        <Check />
                                    </Button>
                                    <Button
                                        size="icon"
                                        variant="outline"
                                        className="size-8 text-red-700 dark:text-red-400"
                                        aria-label={t('Zavrni')}
                                        title={t('Zavrni')}
                                        disabled={busy === booking.id}
                                        onClick={() =>
                                            decide(booking, 'rejected')
                                        }
                                    >
                                        <X />
                                    </Button>
                                </span>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </WidgetCard>
    );
}

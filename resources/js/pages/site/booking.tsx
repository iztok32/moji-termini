import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, CalendarCheck, Clock, Info } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import StatusBadge from '@/components/booking/status-badge';
import { Field, formatPrice } from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { formatLongDate, formatTime, plural } from '@/lib/dates';
import { cancel } from '@/routes/bookings';
import { company as companyPage } from '@/routes/site';
import type { Booking } from '@/types/booking';
import { t } from '@/lib/i18n';

/** Rezervacija za stranko: podrobnosti in odpoved (prijavljen lastnik ali povezava z žetonom). */
export default function BookingPage({
    booking,
    company,
    token,
    cancel_blocker,
    cancellation_hours,
}: {
    booking: Booking;
    company: { name: string; slug: string };
    token: string | null;
    cancel_blocker: string | null;
    cancellation_hours: number | null;
}) {
    const [reason, setReason] = useState('');
    const [processing, setProcessing] = useState(false);
    const nightly = booking.type?.booking_mode === 'nightly';
    const active = ['pending', 'confirmed'].includes(booking.status);

    const submitCancel = () => {
        if (!confirm(t('Ali res želite odpovedati rezervacijo?'))) {
            return;
        }

        router.post(
            cancel.url(booking.reference),
            { token, reason },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <>
            <Head
                title={t('Rezervacija :reference', {
                    reference: booking.reference,
                })}
            />

            <div className="mx-auto max-w-2xl space-y-6">
                <Button asChild variant="ghost" size="sm" className="-ml-2">
                    <Link href={companyPage(company.slug)}>
                        <ArrowLeft />
                        {company.name}
                    </Link>
                </Button>

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="flex flex-wrap items-center gap-3 text-2xl font-semibold">
                            {booking.title}
                            <StatusBadge
                                status={booking.status}
                                label={booking.status_label}
                            />
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {booking.customer_name} · {booking.customer_email}
                        </p>
                    </div>
                    <span className="rounded-md border bg-background px-2 py-1 font-mono text-sm">
                        {booking.reference}
                    </span>
                </div>

                {booking.status === 'pending' && (
                    <p className="flex gap-2 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                        <Clock className="mt-0.5 size-4 shrink-0" />
                        {t('Rezervacija čaka na potrditev ponudnika.')}
                    </p>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <CalendarCheck className="size-4" />
                            {t('Podrobnosti')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-4 text-sm sm:grid-cols-2">
                            <Detail
                                label={nightly ? t('Prihod') : t('Datum')}
                                value={
                                    nightly
                                        ? `${formatLongDate(booking.starts_at)}, ${formatTime(booking.starts_at)}`
                                        : formatLongDate(booking.starts_at)
                                }
                            />
                            <Detail
                                label={nightly ? t('Odhod') : t('Čas')}
                                value={
                                    nightly
                                        ? `${formatLongDate(booking.ends_at)}, ${formatTime(booking.ends_at)}`
                                        : `${formatTime(booking.starts_at)}–${formatTime(booking.ends_at)}`
                                }
                            />
                            {booking.resource && (
                                <Detail
                                    label={
                                        booking.type?.resource_label ?? t('Vir')
                                    }
                                    value={booking.resource.name}
                                />
                            )}
                            {booking.quantity > 1 && (
                                <Detail
                                    label={t('Število')}
                                    value={plural(
                                        booking.quantity,
                                        'oseba|osebi|osebe|oseb',
                                    )}
                                />
                            )}
                            {booking.total_price !== null && (
                                <Detail
                                    label={t('Cena')}
                                    value={formatPrice(booking.total_price)}
                                />
                            )}
                            {booking.cancellation_reason && (
                                <Detail
                                    label={t('Razlog odpovedi')}
                                    value={booking.cancellation_reason}
                                />
                            )}
                        </dl>
                        {booking.notes && (
                            <p className="mt-4 rounded-md bg-muted/50 p-3 text-sm">
                                <span className="text-muted-foreground">
                                    {t('Opomba:')}
                                </span>{' '}
                                {booking.notes}
                            </p>
                        )}
                    </CardContent>
                </Card>

                {token && active && (
                    <p className="flex gap-2 text-xs text-muted-foreground">
                        <Info className="mt-0.5 size-3 shrink-0" />
                        {t(
                            'Shranite povezavo do te strani – z njo si lahko rezervacijo kadar koli ogledate ali jo odpoveste.',
                        )}
                    </p>
                )}

                {active && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {t('Odpoved')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {cancel_blocker ? (
                                <p className="text-sm text-muted-foreground">
                                    {cancel_blocker}{' '}
                                    {t('Za spremembe se obrnite na ponudnika.')}
                                </p>
                            ) : (
                                <>
                                    {cancellation_hours !== null &&
                                        cancellation_hours > 0 && (
                                            <p className="text-sm text-muted-foreground">
                                                {t(
                                                    'Rezervacijo lahko odpoveste najkasneje :hours h pred začetkom.',
                                                    {
                                                        hours: cancellation_hours,
                                                    },
                                                )}
                                            </p>
                                        )}
                                    <Field label={t('Razlog')} htmlFor="reason">
                                        <Input
                                            id="reason"
                                            value={reason}
                                            onChange={(e) =>
                                                setReason(e.target.value)
                                            }
                                            placeholder={t('Neobvezno')}
                                        />
                                    </Field>
                                    <Button
                                        variant="destructive"
                                        onClick={submitCancel}
                                        disabled={processing}
                                    >
                                        {t('Odpovej rezervacijo')}
                                    </Button>
                                </>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

function Detail({ label, value }: { label: string; value: ReactNode }) {
    return (
        <div>
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="font-medium">{value}</dd>
        </div>
    );
}

import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Copy,
    ExternalLink,
    Mail,
    Phone,
    UserRound,
} from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import StatusBadge from '@/components/booking/status-badge';
import { Field, formatPrice, selectClass } from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatLongDate, formatTime, plural } from '@/lib/dates';
import { firstError } from '@/lib/format';
import { index, status, update } from '@/routes/company/bookings';
import type { Booking, HistoryEntry } from '@/types/booking';
import type { Option } from '@/types/offer';
import { t, lt } from '@/lib/i18n';

type ButtonVariant = 'default' | 'destructive' | 'outline' | 'secondary';

const ACTIONS: Record<string, { label: string; variant: ButtonVariant }> = {
    confirmed: { label: lt('Potrdi'), variant: 'default' },
    completed: { label: lt('Označi kot zaključeno'), variant: 'secondary' },
    rejected: { label: lt('Zavrni'), variant: 'destructive' },
    cancelled: { label: lt('Odpovej'), variant: 'outline' },
    no_show: { label: lt('Stranka ni prišla'), variant: 'outline' },
};

const ENDING = ['rejected', 'cancelled'];

/** Podrobnosti rezervacije za osebje: statusi, dodelitev vira, interne opombe in zgodovina. */
export default function BookingShow({
    booking,
    transitions,
    resources,
    can_edit,
    history,
    manage_url,
}: {
    booking: Booking;
    transitions: Option[];
    resources: { id: number; name: string }[];
    can_edit: boolean;
    history: HistoryEntry[];
    manage_url: string;
}) {
    const [reason, setReason] = useState('');
    const notes = useForm({ internal_notes: booking.internal_notes ?? '' });
    const onError = (errors: Record<string, string>) =>
        toast.error(firstError(errors));

    const changeStatus = (value: string) => {
        if (
            ENDING.includes(value) &&
            !confirm(t('Ste prepričani? Rezervacija bo zaključena.'))
        ) {
            return;
        }

        router.post(
            status.url(booking.reference),
            { status: value, reason },
            { preserveScroll: true, onError, onSuccess: () => setReason('') },
        );
    };

    const assign = (resourceId: string) =>
        router.patch(
            update.url(booking.reference),
            { resource_id: resourceId ? Number(resourceId) : null },
            { preserveScroll: true, onError },
        );

    const saveNotes = (e: FormEvent) => {
        e.preventDefault();
        notes.patch(update.url(booking.reference), {
            preserveScroll: true,
            onError,
        });
    };

    const nightly = booking.type?.booking_mode === 'nightly';
    const active = ['pending', 'confirmed'].includes(booking.status);

    return (
        <>
            <Head title={`${booking.reference} · ${booking.customer_name}`} />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <Button asChild variant="ghost" size="sm" className="-ml-2">
                        <Link href={index()}>
                            <ArrowLeft />
                            {t('Rezervacije')}
                        </Link>
                    </Button>
                </div>

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="flex flex-wrap items-center gap-3 text-2xl font-semibold">
                            {booking.customer_name}
                            <StatusBadge
                                status={booking.status}
                                label={booking.status_label}
                            />
                        </h1>
                        <p className="mt-1 text-muted-foreground">
                            {booking.title}
                        </p>
                    </div>
                    <span className="rounded-md border px-2 py-1 font-mono text-sm">
                        {booking.reference}
                    </span>
                </div>

                <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
                    <div className="space-y-6">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    {t('Podrobnosti')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-4 text-sm sm:grid-cols-2">
                                    <Detail
                                        label={nightly ? t('Od') : t('Datum')}
                                        value={
                                            nightly
                                                ? `${formatLongDate(booking.starts_at)}, ${formatTime(booking.starts_at)}`
                                                : formatLongDate(
                                                      booking.starts_at,
                                                  )
                                        }
                                    />
                                    <Detail
                                        label={nightly ? t('Do') : t('Čas')}
                                        value={
                                            nightly
                                                ? `${formatLongDate(booking.ends_at)}, ${formatTime(booking.ends_at)}`
                                                : `${formatTime(booking.starts_at)}–${formatTime(booking.ends_at)}`
                                        }
                                    />
                                    {booking.service && (
                                        <Detail
                                            label={t('Storitev')}
                                            value={booking.service.name}
                                        />
                                    )}
                                    {booking.timeslot && (
                                        <Detail
                                            label={t('Termin')}
                                            value={booking.timeslot.name}
                                        />
                                    )}
                                    {booking.quantity > 1 && (
                                        <Detail
                                            label={t('Količina')}
                                            value={plural(
                                                booking.quantity,
                                                'oseba|osebi|osebe|oseb',
                                            )}
                                        />
                                    )}
                                    {booking.total_price !== null && (
                                        <Detail
                                            label={t('Cena')}
                                            value={formatPrice(
                                                booking.total_price,
                                            )}
                                        />
                                    )}
                                    <Detail
                                        label={t('Ustvarjena')}
                                        value={`${booking.created_at ? `${formatDate(booking.created_at)} ${formatTime(booking.created_at)}` : ''}${booking.created_by ? ` · ${booking.created_by}` : ''}`}
                                    />
                                    {booking.confirmed_at && (
                                        <Detail
                                            label={t('Potrjena')}
                                            value={`${formatDate(booking.confirmed_at)} ${formatTime(booking.confirmed_at)}`}
                                        />
                                    )}
                                    {booking.cancelled_at && (
                                        <Detail
                                            label={t('Zaključena')}
                                            value={`${formatDate(booking.cancelled_at)} ${formatTime(booking.cancelled_at)}${booking.cancellation_reason ? ` — ${booking.cancellation_reason}` : ''}`}
                                        />
                                    )}
                                </dl>
                                {booking.notes && (
                                    <p className="mt-4 rounded-md bg-muted/50 p-3 text-sm">
                                        <span className="text-muted-foreground">
                                            {t('Opomba stranke:')}
                                        </span>{' '}
                                        {booking.notes}
                                    </p>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    {booking.type?.resource_label ?? t('Vir')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <select
                                    className={selectClass}
                                    value={booking.resource?.id ?? ''}
                                    onChange={(e) => assign(e.target.value)}
                                    disabled={!can_edit || !active}
                                    aria-label={
                                        booking.type?.resource_label ?? t('Vir')
                                    }
                                >
                                    <option value="">
                                        {t('— Ni dodeljeno —')}
                                    </option>
                                    {resources.map((r) => (
                                        <option key={r.id} value={r.id}>
                                            {r.name}
                                        </option>
                                    ))}
                                </select>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    {t(
                                        'Dodelite lahko samo vir, ki je v tem času prost.',
                                    )}
                                </p>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    {t('Interne opombe')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <form
                                    onSubmit={saveNotes}
                                    className="space-y-2"
                                >
                                    <Textarea
                                        rows={3}
                                        value={notes.data.internal_notes}
                                        onChange={(e) =>
                                            notes.setData(
                                                'internal_notes',
                                                e.target.value,
                                            )
                                        }
                                        readOnly={!can_edit}
                                        placeholder={t(
                                            'Stranka opomb ne vidi.',
                                        )}
                                    />
                                    {can_edit && (
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="secondary"
                                            disabled={
                                                notes.processing ||
                                                !notes.isDirty
                                            }
                                        >
                                            {t('Shrani')}
                                        </Button>
                                    )}
                                </form>
                            </CardContent>
                        </Card>
                    </div>

                    <div className="space-y-6">
                        {can_edit && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        {t('Dejanja')}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-3">
                                    {transitions.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            {t('Ni nadaljnjih dejanj.')}
                                        </p>
                                    )}
                                    {transitions.some((s) =>
                                        ENDING.includes(s.value),
                                    ) && (
                                        <Field
                                            label={t('Razlog')}
                                            htmlFor="reason"
                                        >
                                            <Input
                                                id="reason"
                                                value={reason}
                                                onChange={(e) =>
                                                    setReason(e.target.value)
                                                }
                                                placeholder={t('Neobvezno')}
                                            />
                                        </Field>
                                    )}
                                    <div className="flex flex-col gap-2">
                                        {transitions.map((s) => (
                                            <Button
                                                key={s.value}
                                                variant={
                                                    ACTIONS[s.value]?.variant ??
                                                    'outline'
                                                }
                                                onClick={() =>
                                                    changeStatus(s.value)
                                                }
                                            >
                                                {ACTIONS[s.value]
                                                    ? t(ACTIONS[s.value].label)
                                                    : s.label}
                                            </Button>
                                        ))}
                                    </div>
                                </CardContent>
                            </Card>
                        )}

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    {t('Stranka')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm">
                                <p className="flex items-center gap-2">
                                    <UserRound className="size-4 text-muted-foreground" />
                                    {booking.customer_name}
                                    {!booking.user && (
                                        <span className="text-xs text-muted-foreground">
                                            {t('(brez računa)')}
                                        </span>
                                    )}
                                </p>
                                <a
                                    className="flex items-center gap-2 hover:underline"
                                    href={`mailto:${booking.customer_email}`}
                                >
                                    <Mail className="size-4 text-muted-foreground" />
                                    {booking.customer_email}
                                </a>
                                {booking.customer_phone && (
                                    <a
                                        className="flex items-center gap-2 hover:underline"
                                        href={`tel:${booking.customer_phone}`}
                                    >
                                        <Phone className="size-4 text-muted-foreground" />
                                        {booking.customer_phone}
                                    </a>
                                )}
                                <div className="flex gap-2 pt-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => {
                                            void navigator.clipboard.writeText(
                                                manage_url,
                                            );
                                            toast.success(
                                                t('Povezava je kopirana.'),
                                            );
                                        }}
                                    >
                                        <Copy />
                                        {t('Povezava za stranko')}
                                    </Button>
                                    <Button size="sm" variant="ghost" asChild>
                                        <a
                                            href={manage_url}
                                            target="_blank"
                                            rel="noreferrer"
                                            aria-label={t(
                                                'Odpri stran za stranko',
                                            )}
                                        >
                                            <ExternalLink />
                                        </a>
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>

                        {history.length > 0 && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        {t('Zgodovina')}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <ol className="relative space-y-4 border-l pl-4">
                                        {history.map((h) => (
                                            <li key={h.id} className="relative">
                                                <span className="absolute top-1.5 -left-[1.3rem] size-2 rounded-full bg-primary/70 ring-4 ring-card" />
                                                <p className="text-sm">
                                                    {h.text}
                                                </p>
                                                {h.note && (
                                                    <p className="text-xs text-muted-foreground italic">
                                                        „{h.note}“
                                                    </p>
                                                )}
                                                <p className="text-xs text-muted-foreground">
                                                    {h.at &&
                                                        `${formatDate(h.at)} ${formatTime(h.at)} · `}
                                                    {h.actor}
                                                </p>
                                            </li>
                                        ))}
                                    </ol>
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

BookingShow.layout = {
    breadcrumbs: [{ title: lt('Rezervacije'), href: index() }],
};

function Detail({ label, value }: { label: string; value: ReactNode }) {
    return (
        <div>
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="font-medium">{value}</dd>
        </div>
    );
}

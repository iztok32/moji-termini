import { Head, Link, router } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    CalendarCheck,
    Info,
    Loader2,
    LogIn,
} from 'lucide-react';
import type { FormEvent, JSX } from 'react';
import { useState } from 'react';
import HourlyPicker from '@/components/booking/hourly-picker';
import NightlyPicker from '@/components/booking/nightly-picker';
import { ResourceShowcase } from '@/components/booking/resource-details';
import ServicePicker from '@/components/booking/service-picker';
import TimeslotPicker from '@/components/booking/timeslot-picker';
import type { PickerProps, Selection } from '@/components/booking/types';
import { Field, formatPrice } from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { offerIcon } from '@/lib/offer-icons';
import { login, register } from '@/routes';
import { availability, company as companyPage, store } from '@/routes/site';
import type {
    PickerResource,
    PickerService,
    PickerType,
} from '@/types/booking';
import type { BookingMode } from '@/types/offer';
import { t } from '@/lib/i18n';

const PICKERS: Record<BookingMode, (p: PickerProps) => JSX.Element> = {
    timeslot: TimeslotPicker,
    service: ServicePicker,
    nightly: NightlyPicker,
    hourly: HourlyPicker,
};

// Napake, ki se nanašajo na izbiro termina in ne na polje obrazca
const SELECTION_FIELDS = [
    'booking',
    'auth',
    'resource_type',
    'timeslot_id',
    'service_id',
    'resource_id',
    'date',
    'time',
    'start_time',
    'end_time',
    'start_date',
    'end_date',
    'quantity',
];

type Props = {
    company: { name: string; slug: string };
    type: PickerType;
    resources: PickerResource[];
    services: PickerService[];
    today: string;
    last_bookable_date: string;
    requires_login: boolean;
    customer: { name: string; email: string } | null;
};

/** Javna rezervacija: izbira termina in podatki stranke (gost ali prijavljen uporabnik). */
export default function Book({
    company,
    type,
    resources,
    services,
    today,
    last_bookable_date,
    requires_login,
    customer,
}: Props) {
    const [selection, setSelection] = useState<Selection | null>(null);
    const [reloadKey, setReloadKey] = useState(0);
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [form, setForm] = useState({
        customer_name: '',
        customer_email: '',
        customer_phone: '',
        notes: '',
    });
    const set = (key: keyof typeof form, value: string) =>
        setForm((f) => ({ ...f, [key]: value }));

    const Picker = PICKERS[type.booking_mode];
    const Icon = offerIcon(type.icon);
    const selectionErrors = Object.entries(errors)
        .filter(([k]) => SELECTION_FIELDS.includes(k))
        .map(([, v]) => v);

    const submit = (e: FormEvent) => {
        e.preventDefault();

        if (!selection) {
            return;
        }

        const contact = customer
            ? { customer_phone: form.customer_phone, notes: form.notes }
            : form;

        router.post(
            store.url([company.slug, type.slug]),
            { ...selection.payload, ...contact },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (errs) => {
                    setErrors(errs);

                    // Izbira morda ni več prosta — osveži razpoložljivost
                    if (
                        Object.keys(errs).some((k) =>
                            SELECTION_FIELDS.includes(k),
                        )
                    ) {
                        setReloadKey((k) => k + 1);
                    }
                },
            },
        );
    };

    return (
        <>
            <Head title={`${type.name} · ${company.name}`} />

            <div className="space-y-6">
                <Button asChild variant="ghost" size="sm" className="-ml-2">
                    <Link href={companyPage(company.slug)}>
                        <ArrowLeft />
                        {company.name}
                    </Link>
                </Button>

                <div className="flex items-start gap-4">
                    <span
                        className="flex size-12 shrink-0 items-center justify-center rounded-xl"
                        style={{
                            background: `${type.color ?? '#3b5bdb'}1a`,
                            color: type.color ?? undefined,
                        }}
                    >
                        <Icon className="size-6" />
                    </span>
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {type.name}
                        </h1>
                        {type.description && (
                            <p className="mt-1 max-w-2xl text-sm text-muted-foreground">
                                {type.description}
                            </p>
                        )}
                        {!type.is_active && (
                            <p className="mt-1 text-xs font-medium text-amber-600">
                                {t(
                                    'Ponudba je izklopljena; vidite jo samo kot član osebja.',
                                )}
                            </p>
                        )}
                    </div>
                </div>

                <ResourceShowcase type={type} resources={resources} />

                {requires_login ? (
                    <Card>
                        <CardContent className="flex flex-col items-center gap-4 py-10 text-center">
                            <LogIn className="size-8 text-muted-foreground" />
                            <div>
                                <p className="font-medium">
                                    {t('Za rezervacijo se prijavite.')}
                                </p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {t(
                                        'Po prijavi ali registraciji se vrnete na to stran.',
                                    )}
                                </p>
                            </div>
                            <div className="flex gap-2">
                                <Button asChild>
                                    <Link href={login()}>{t('Prijava')}</Link>
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={register()}>
                                        {t('Registracija')}
                                    </Link>
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                ) : (
                    <form
                        onSubmit={submit}
                        className="grid gap-6 lg:grid-cols-[1fr_340px]"
                    >
                        <Card>
                            <CardContent>
                                <Picker
                                    availabilityUrl={availability.url([
                                        company.slug,
                                        type.slug,
                                    ])}
                                    type={type}
                                    resources={resources}
                                    services={services}
                                    today={today}
                                    lastBookableDate={last_bookable_date}
                                    onChange={setSelection}
                                    reloadKey={reloadKey}
                                />
                            </CardContent>
                        </Card>

                        <div className="space-y-4 lg:sticky lg:top-4 lg:self-start">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <CalendarCheck className="size-4" />
                                        {t('Vaša rezervacija')}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-4">
                                    {selection ? (
                                        <div className="space-y-1 text-sm">
                                            {selection.summary.lines.map(
                                                (line, i) => (
                                                    <p
                                                        key={i}
                                                        className={
                                                            i === 0
                                                                ? 'font-medium'
                                                                : 'text-muted-foreground'
                                                        }
                                                    >
                                                        {line}
                                                    </p>
                                                ),
                                            )}
                                            {selection.summary.price !==
                                                null && (
                                                <p className="flex items-center justify-between border-t pt-2 font-semibold">
                                                    <span>{t('Skupaj')}</span>
                                                    <span>
                                                        {formatPrice(
                                                            selection.summary
                                                                .price,
                                                        )}
                                                    </span>
                                                </p>
                                            )}
                                        </div>
                                    ) : (
                                        <p className="text-sm text-muted-foreground">
                                            {t(
                                                'Izberite, kaj želite rezervirati.',
                                            )}
                                        </p>
                                    )}

                                    {selectionErrors.length > 0 && (
                                        <div className="flex gap-2 rounded-md border border-destructive/30 bg-destructive/10 p-3 text-sm text-destructive">
                                            <AlertCircle className="mt-0.5 size-4 shrink-0" />
                                            <div>
                                                {selectionErrors.map((m, i) => (
                                                    <p key={i}>{m}</p>
                                                ))}
                                            </div>
                                        </div>
                                    )}

                                    <div className="space-y-3">
                                        {customer ? (
                                            <p className="text-sm">
                                                <span className="text-muted-foreground">
                                                    {t('Rezervacija za:')}
                                                </span>{' '}
                                                {customer.name} (
                                                {customer.email})
                                            </p>
                                        ) : (
                                            <>
                                                <Field
                                                    label={t('Ime in priimek')}
                                                    htmlFor="customer_name"
                                                    error={errors.customer_name}
                                                >
                                                    <Input
                                                        id="customer_name"
                                                        autoComplete="name"
                                                        value={
                                                            form.customer_name
                                                        }
                                                        onChange={(e) =>
                                                            set(
                                                                'customer_name',
                                                                e.target.value,
                                                            )
                                                        }
                                                    />
                                                </Field>
                                                <Field
                                                    label={t('E-pošta')}
                                                    htmlFor="customer_email"
                                                    error={
                                                        errors.customer_email
                                                    }
                                                >
                                                    <Input
                                                        id="customer_email"
                                                        type="email"
                                                        autoComplete="email"
                                                        value={
                                                            form.customer_email
                                                        }
                                                        onChange={(e) =>
                                                            set(
                                                                'customer_email',
                                                                e.target.value,
                                                            )
                                                        }
                                                    />
                                                </Field>
                                            </>
                                        )}
                                        <Field
                                            label={
                                                customer
                                                    ? t('Telefon (neobvezno)')
                                                    : t('Telefon')
                                            }
                                            htmlFor="customer_phone"
                                            error={errors.customer_phone}
                                        >
                                            <Input
                                                id="customer_phone"
                                                type="tel"
                                                autoComplete="tel"
                                                value={form.customer_phone}
                                                onChange={(e) =>
                                                    set(
                                                        'customer_phone',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label={t('Opomba')}
                                            htmlFor="notes"
                                            error={errors.notes}
                                        >
                                            <Textarea
                                                id="notes"
                                                rows={2}
                                                value={form.notes}
                                                onChange={(e) =>
                                                    set('notes', e.target.value)
                                                }
                                                placeholder={t('Neobvezno')}
                                            />
                                        </Field>
                                    </div>

                                    <Button
                                        type="submit"
                                        className="w-full"
                                        disabled={!selection || processing}
                                    >
                                        {processing && (
                                            <Loader2 className="animate-spin" />
                                        )}
                                        {type.requires_approval
                                            ? t('Pošlji povpraševanje')
                                            : t('Potrdi rezervacijo')}
                                    </Button>

                                    <div className="space-y-1 text-xs text-muted-foreground">
                                        {type.requires_approval && (
                                            <p className="flex gap-1.5">
                                                <Info className="mt-0.5 size-3 shrink-0" />
                                                {t(
                                                    'Rezervacijo mora potrditi ponudnik.',
                                                )}
                                            </p>
                                        )}
                                        {type.cancellation_hours !== null &&
                                            type.cancellation_hours > 0 && (
                                                <p className="flex gap-1.5">
                                                    <Info className="mt-0.5 size-3 shrink-0" />
                                                    {t(
                                                        'Brezplačna odpoved najkasneje :hours h pred začetkom.',
                                                        {
                                                            hours: type.cancellation_hours,
                                                        },
                                                    )}
                                                </p>
                                            )}
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                    </form>
                )}
            </div>
        </>
    );
}

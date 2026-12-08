import { Head, Link, router } from '@inertiajs/react';
import { AlertCircle, ArrowLeft, CalendarCheck, Loader2 } from 'lucide-react';
import type { FormEvent, JSX } from 'react';
import { useState } from 'react';
import HourlyPicker from '@/components/booking/hourly-picker';
import NightlyPicker from '@/components/booking/nightly-picker';
import ServicePicker from '@/components/booking/service-picker';
import TimeslotPicker from '@/components/booking/timeslot-picker';
import type { PickerProps, Selection } from '@/components/booking/types';
import Heading from '@/components/heading';
import { Field, formatPrice } from '@/components/offer/form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { offerIcon } from '@/lib/offer-icons';
import { availability, create, index, store } from '@/routes/company/bookings';
import type {
    PickerResource,
    PickerService,
    PickerType,
    TypeOption,
} from '@/types/booking';
import type { BookingMode } from '@/types/offer';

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
    types: TypeOption[];
    type: PickerType | null;
    resources: PickerResource[];
    services: PickerService[];
    today: string;
    last_bookable_date: string;
};

/** Vnos rezervacije za stranko: izbira ponudbe, termina in podatkov stranke. */
export default function BookingCreate(props: Props) {
    const { types, type } = props;

    return (
        <>
            <Head title="Nova rezervacija" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <Button asChild variant="ghost" size="sm" className="-ml-2">
                        <Link href={type ? create() : index()}>
                            <ArrowLeft />
                            {type ? 'Izbira ponudbe' : 'Rezervacije'}
                        </Link>
                    </Button>
                </div>

                {type ? (
                    <BookingForm {...props} type={type} />
                ) : (
                    <TypeChooser types={types} />
                )}
            </div>
        </>
    );
}

BookingCreate.layout = {
    breadcrumbs: [
        { title: 'Rezervacije', href: index() },
        { title: 'Nova rezervacija', href: create() },
    ],
};

function TypeChooser({ types }: { types: TypeOption[] }) {
    return (
        <>
            <Heading
                title="Nova rezervacija"
                description="Izberite, kaj stranka rezervira."
            />
            {types.length === 0 ? (
                <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                    Podjetje še nima ponudbe.
                </div>
            ) : (
                <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    {types.map((t) => {
                        const Icon = offerIcon(t.icon);

                        return (
                            <Link
                                key={t.id}
                                href={create({ query: { type: t.slug } })}
                                className="flex items-center gap-4 rounded-xl border bg-card p-4 transition hover:border-primary/50"
                            >
                                <span
                                    className="flex size-11 shrink-0 items-center justify-center rounded-lg"
                                    style={{
                                        background: `${t.color ?? '#3b5bdb'}1a`,
                                        color: t.color ?? undefined,
                                    }}
                                >
                                    <Icon className="size-5" />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="flex flex-wrap items-center gap-2 font-semibold">
                                        {t.name}
                                        {!t.is_active && (
                                            <Badge variant="secondary">
                                                Izklopljeno
                                            </Badge>
                                        )}
                                    </span>
                                    <span className="block text-sm text-muted-foreground">
                                        {t.mode_label}
                                    </span>
                                </span>
                            </Link>
                        );
                    })}
                </div>
            )}
        </>
    );
}

function BookingForm({
    type,
    resources,
    services,
    today,
    last_bookable_date,
}: Props & { type: PickerType }) {
    const [selection, setSelection] = useState<Selection | null>(null);
    const [reloadKey, setReloadKey] = useState(0);
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [form, setForm] = useState({
        customer_name: '',
        customer_email: '',
        customer_phone: '',
        notes: '',
        internal_notes: '',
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

        router.post(
            store.url(),
            { resource_type: type.slug, ...selection.payload, ...form },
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
                    <p className="mt-1 text-sm text-muted-foreground">
                        Vnos rezervacije za stranko. Kot član osebja lahko
                        rezervirate tudi zunaj okna za stranke; rezervacija je
                        takoj potrjena.
                    </p>
                    {!type.is_active && (
                        <p className="mt-1 text-xs font-medium text-amber-600">
                            Ta ponudba je izklopljena in je strankam ne
                            prikazujemo.
                        </p>
                    )}
                </div>
            </div>

            <form
                onSubmit={submit}
                className="grid gap-6 lg:grid-cols-[1fr_340px]"
            >
                <Card>
                    <CardContent>
                        <Picker
                            key={type.slug}
                            availabilityUrl={availability.url(type.slug)}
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
                                Rezervacija
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {selection ? (
                                <div className="space-y-1 text-sm">
                                    {selection.summary.lines.map((line, i) => (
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
                                    ))}
                                    {selection.summary.price !== null && (
                                        <p className="flex items-center justify-between border-t pt-2 font-semibold">
                                            <span>Skupaj</span>
                                            <span>
                                                {formatPrice(
                                                    selection.summary.price,
                                                )}
                                            </span>
                                        </p>
                                    )}
                                </div>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Izberite termin.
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
                                <Field
                                    label="Ime in priimek"
                                    htmlFor="customer_name"
                                    error={errors.customer_name}
                                >
                                    <Input
                                        id="customer_name"
                                        value={form.customer_name}
                                        onChange={(e) =>
                                            set('customer_name', e.target.value)
                                        }
                                    />
                                </Field>
                                <Field
                                    label="E-pošta"
                                    htmlFor="customer_email"
                                    error={errors.customer_email}
                                >
                                    <Input
                                        id="customer_email"
                                        type="email"
                                        value={form.customer_email}
                                        onChange={(e) =>
                                            set(
                                                'customer_email',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Telefon"
                                    htmlFor="customer_phone"
                                    error={errors.customer_phone}
                                >
                                    <Input
                                        id="customer_phone"
                                        type="tel"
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
                                    label="Opomba stranke"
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
                                    />
                                </Field>
                                <Field
                                    label="Interna opomba"
                                    htmlFor="internal_notes"
                                    error={errors.internal_notes}
                                    hint="Stranka je ne vidi."
                                >
                                    <Textarea
                                        id="internal_notes"
                                        rows={2}
                                        value={form.internal_notes}
                                        onChange={(e) =>
                                            set(
                                                'internal_notes',
                                                e.target.value,
                                            )
                                        }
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
                                Shrani rezervacijo
                            </Button>
                        </CardContent>
                    </Card>
                </div>
            </form>
        </>
    );
}

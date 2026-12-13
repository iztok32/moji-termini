import { Head, Link, router } from '@inertiajs/react';
import { CalendarDays, Plus, Search } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import BookingRow from '@/components/booking/booking-row';
import Heading from '@/components/heading';
import { selectClass } from '@/components/offer/form';
import type { Paginated } from '@/components/pagination';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { calendar, create, index } from '@/routes/company/bookings';
import type { Booking, TypeOption } from '@/types/booking';
import type { Option } from '@/types/offer';
import { t, lt } from '@/lib/i18n';

type Filters = {
    type?: number;
    status?: string;
    from?: string;
    to?: string;
    q?: string;
    upcoming_only: boolean;
};

export default function BookingsIndex({
    bookings,
    filters,
    types,
    statuses,
    can_create,
}: {
    bookings: Paginated<Booking>;
    filters: Filters;
    types: TypeOption[];
    statuses: Option[];
    can_create: boolean;
}) {
    const [values, setValues] = useState({
        q: filters.q ?? '',
        type: filters.type ? String(filters.type) : '',
        status: filters.status ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
    });

    const apply = (next = values) => {
        const query = Object.fromEntries(
            Object.entries(next).filter(([, v]) => v !== ''),
        );
        router.get(index.url(), query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const change = (key: keyof typeof values, value: string) => {
        const next = { ...values, [key]: value };
        setValues(next);

        if (key !== 'q') {
            apply(next);
        }
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        apply();
    };

    return (
        <>
            <Head title={t('Rezervacije')} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={t('Rezervacije')}
                        description={
                            filters.upcoming_only
                                ? t(
                                      'Prihajajoče rezervacije. Za pretekle nastavite obdobje.',
                                  )
                                : t('Najdenih rezervacij: :total', {
                                      total: bookings.total,
                                  })
                        }
                    />
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={calendar()}>
                                <CalendarDays />
                                {t('Koledar')}
                            </Link>
                        </Button>
                        {can_create && (
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus />
                                    {t('Nova rezervacija')}
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-wrap items-end gap-2"
                >
                    <div className="relative min-w-56 flex-1">
                        <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                        <Input
                            className="pl-9"
                            placeholder={t('Ime, e-pošta, telefon ali oznaka')}
                            value={values.q}
                            onChange={(e) => change('q', e.target.value)}
                        />
                    </div>
                    <select
                        className={cn(selectClass, 'w-auto')}
                        value={values.type}
                        onChange={(e) => change('type', e.target.value)}
                        aria-label={t('Ponudba')}
                    >
                        <option value="">{t('Vsa ponudba')}</option>
                        {types.map((item) => (
                            <option key={item.id} value={item.id}>
                                {item.name}
                            </option>
                        ))}
                    </select>
                    <select
                        className={cn(selectClass, 'w-auto')}
                        value={values.status}
                        onChange={(e) => change('status', e.target.value)}
                        aria-label={t('Status')}
                    >
                        <option value="">{t('Vsi statusi')}</option>
                        <option value="active">
                            {t('Aktivne (čakajoče in potrjene)')}
                        </option>
                        {statuses.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
                    </select>
                    <Input
                        type="date"
                        className="w-auto"
                        value={values.from}
                        onChange={(e) => change('from', e.target.value)}
                        aria-label={t('Od')}
                    />
                    <Input
                        type="date"
                        className="w-auto"
                        value={values.to}
                        onChange={(e) => change('to', e.target.value)}
                        aria-label={t('Do')}
                    />
                    <Button type="submit" variant="secondary">
                        {t('Išči')}
                    </Button>
                </form>

                {bookings.data.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                        {t('Ni rezervacij.')}
                    </div>
                ) : (
                    <div className="space-y-2">
                        {bookings.data.map((b) => (
                            <BookingRow key={b.id} booking={b} />
                        ))}
                    </div>
                )}

                <Pagination page={bookings} />
            </div>
        </>
    );
}

BookingsIndex.layout = {
    breadcrumbs: [{ title: lt('Rezervacije'), href: index() }],
};

import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
import Heading from '@/components/heading';
import {
    CheckRow,
    Field,
    numberOrNull,
    selectClass,
} from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatTime } from '@/lib/dates';
import {
    affected as affectedRoute,
    destroy,
    store,
} from '@/routes/company/closures';
import { edit as offerEdit } from '@/routes/company/resource-types';
import { index } from '@/routes/company/schedule';
import { t, lt } from '@/lib/i18n';

type ClosureRow = {
    id: number;
    type: string | null;
    resource: string | null;
    starts_at: string;
    ends_at: string;
    reason: string | null;
};

type Affected = {
    count: number;
    can_cancel: boolean;
    bookings: {
        reference: string;
        title: string;
        when: string;
        customer: string;
    }[];
};

type Props = {
    closures: ClosureRow[];
    types: { id: number; name: string; slug: string }[];
    resources: { id: number; name: string; resource_type_id: number }[];
    can_edit: boolean;
    can_edit_offer: boolean;
};

/** Urnik: zaprtja in odsotnosti za celo podjetje, posamezno ponudbo ali vir. */
export default function ScheduleIndex({
    closures,
    types,
    resources,
    can_edit,
    can_edit_offer,
}: Props) {
    return (
        <>
            <Head title={t('Urnik')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('Urnik')}
                    description={t(
                        'Prazniki, dopusti, servis … V času zaprtja ni mogoče rezervirati.',
                    )}
                />

                {can_edit_offer && types.length > 0 && (
                    <div className="rounded-lg border bg-muted/30 p-3 text-sm">
                        <span className="text-muted-foreground">
                            {t(
                                'Delovni čas nastavite pri posamezni ponudbi:',
                            )}{' '}
                        </span>
                        {types.map((item, i) => (
                            <span key={item.id}>
                                {i > 0 && ', '}
                                <Link
                                    href={offerEdit(item.slug)}
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    {item.name}
                                </Link>
                            </span>
                        ))}
                    </div>
                )}

                {can_edit && (
                    <ClosureForm types={types} resources={resources} />
                )}

                <section className="space-y-3">
                    <h2 className="text-base font-semibold">{t('Zaprtja')}</h2>
                    <ClosureList closures={closures} canEdit={can_edit} />
                </section>
            </div>
        </>
    );
}

ScheduleIndex.layout = {
    breadcrumbs: [{ title: lt('Urnik'), href: index() }],
};

/**
 * Dodajanje zaprtja: celodnevno ali v urah, za vir, ponudbo ali celo podjetje.
 * Pokaže rezervacije v tem obdobju in jih po želji odpove.
 */
function ClosureForm({ types, resources }: Pick<Props, 'types' | 'resources'>) {
    const form = useForm({
        resource_type_id: null as number | null,
        resource_id: null as number | null,
        all_day: true,
        starts_at: '',
        ends_at: '',
        reason: '',
        cancel_bookings: false,
    });
    const d = form.data;
    const visibleResources = d.resource_type_id
        ? resources.filter((r) => r.resource_type_id === d.resource_type_id)
        : resources;
    const [affected, setAffected] = useState<Affected | null>(null);

    useEffect(() => {
        if (!d.starts_at || !d.ends_at || d.ends_at < d.starts_at) {
            setAffected(null);

            return;
        }

        const controller = new AbortController();
        const query = new URLSearchParams({
            all_day: d.all_day ? '1' : '0',
            starts_at: d.starts_at,
            ends_at: d.ends_at,
        });

        if (d.resource_type_id) {
            query.set('resource_type_id', String(d.resource_type_id));
        }

        if (d.resource_id) {
            query.set('resource_id', String(d.resource_id));
        }

        const timer = setTimeout(() => {
            fetch(`${affectedRoute.url()}?${query}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            })
                .then((r) => (r.ok ? r.json() : null))
                .then((data: Affected | null) => setAffected(data))
                .catch(() => undefined);
        }, 300);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [d.resource_type_id, d.resource_id, d.all_day, d.starts_at, d.ends_at]);

    const submit = (e: FormEvent) => {
        e.preventDefault();

        if (
            d.cancel_bookings &&
            affected?.count &&
            !confirm(t('Odpovem :count rezervacij?', { count: affected.count }))
        ) {
            return;
        }

        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset(
                    'starts_at',
                    'ends_at',
                    'reason',
                    'resource_id',
                    'cancel_bookings',
                );
                setAffected(null);
            },
        });
    };

    return (
        <form
            onSubmit={submit}
            className="grid gap-4 rounded-lg border bg-card p-4 md:grid-cols-2"
        >
            <Field
                label={t('Velja za')}
                htmlFor="resource_type_id"
                error={form.errors.resource_type_id}
            >
                <select
                    id="resource_type_id"
                    className={selectClass}
                    value={d.resource_type_id ?? ''}
                    onChange={(e) =>
                        form.setData({
                            ...d,
                            resource_type_id: numberOrNull(e.target.value),
                            resource_id: null,
                        })
                    }
                >
                    <option value="">{t('Celotno podjetje')}</option>
                    {types.map((item) => (
                        <option key={item.id} value={item.id}>
                            {item.name}
                        </option>
                    ))}
                </select>
            </Field>
            <Field
                label={t('Vir')}
                htmlFor="resource_id"
                error={form.errors.resource_id}
            >
                <select
                    id="resource_id"
                    className={selectClass}
                    value={d.resource_id ?? ''}
                    onChange={(e) =>
                        form.setData(
                            'resource_id',
                            numberOrNull(e.target.value),
                        )
                    }
                >
                    <option value="">
                        {d.resource_type_id ? t('Vsi viri te ponudbe') : '—'}
                    </option>
                    {visibleResources.map((r) => (
                        <option key={r.id} value={r.id}>
                            {r.name}
                        </option>
                    ))}
                </select>
            </Field>
            <div className="md:col-span-2">
                <CheckRow
                    id="all_day"
                    checked={d.all_day}
                    onChange={(v) =>
                        form.setData({
                            ...d,
                            all_day: v,
                            starts_at: '',
                            ends_at: '',
                        })
                    }
                    label={t('Cel dan')}
                    description={t(
                        'Zaprto od začetka prvega do konca zadnjega dne.',
                    )}
                />
            </div>
            <Field
                label={d.all_day ? t('Prvi dan') : t('Od')}
                htmlFor="starts_at"
                error={form.errors.starts_at}
            >
                <Input
                    id="starts_at"
                    type={d.all_day ? 'date' : 'datetime-local'}
                    value={d.starts_at}
                    onChange={(e) => form.setData('starts_at', e.target.value)}
                />
            </Field>
            <Field
                label={d.all_day ? t('Zadnji dan') : t('Do')}
                htmlFor="ends_at"
                error={form.errors.ends_at}
            >
                <Input
                    id="ends_at"
                    type={d.all_day ? 'date' : 'datetime-local'}
                    value={d.ends_at}
                    onChange={(e) => form.setData('ends_at', e.target.value)}
                />
            </Field>
            <Field
                label={t('Razlog')}
                htmlFor="reason"
                error={form.errors.reason}
                className="md:col-span-2"
            >
                <Input
                    id="reason"
                    value={d.reason}
                    onChange={(e) => form.setData('reason', e.target.value)}
                    placeholder={t('npr. dopust, servis, praznik')}
                />
            </Field>

            {affected && affected.count > 0 && (
                <div className="space-y-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm md:col-span-2 dark:border-amber-500/40 dark:bg-amber-500/10">
                    <p className="flex items-center gap-2 font-medium text-amber-900 dark:text-amber-200">
                        <AlertTriangle className="size-4" />
                        {t('Aktivne rezervacije v tem obdobju:')}{' '}
                        {affected.count}
                    </p>
                    <ul className="space-y-0.5 text-xs text-amber-900/80 dark:text-amber-100/80">
                        {affected.bookings.map((b) => (
                            <li key={b.reference}>
                                {b.when} · {b.title} · {b.customer}
                            </li>
                        ))}
                        {affected.count > affected.bookings.length && (
                            <li>…</li>
                        )}
                    </ul>
                    {affected.can_cancel ? (
                        <CheckRow
                            id="cancel_bookings"
                            checked={d.cancel_bookings}
                            onChange={(v) => form.setData('cancel_bookings', v)}
                            label={t('Odpovej te rezervacije')}
                            description={t(
                                'Sicer rezervacije ostanejo in stranke obvestite sami.',
                            )}
                        />
                    ) : (
                        <p className="text-xs text-amber-900/80 dark:text-amber-100/80">
                            {t(
                                'Rezervacije ostanejo. Obvestite stranke ali prosite nekoga, ki upravlja rezervacije.',
                            )}
                        </p>
                    )}
                </div>
            )}

            <div className="md:col-span-2">
                <Button
                    type="submit"
                    variant={d.cancel_bookings ? 'destructive' : 'default'}
                    disabled={form.processing}
                >
                    {d.cancel_bookings && affected?.count
                        ? t('Dodaj zaprtje in odpovej rezervacije (:count)', {
                              count: affected.count,
                          })
                        : t('Dodaj zaprtje')}
                </Button>
            </div>
        </form>
    );
}

/** Seznam zaprtij; celodnevna zaprtja (00:00–00:00) so prikazana kot dnevi. */
function ClosureList({
    closures,
    canEdit,
}: {
    closures: ClosureRow[];
    canEdit: boolean;
}) {
    if (closures.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">{t('Ni zaprtij.')}</p>
        );
    }

    const describe = (c: ClosureRow) => {
        const allDay =
            formatTime(c.starts_at) === '00:00' &&
            formatTime(c.ends_at) === '00:00';

        if (!allDay) {
            return `${formatDate(c.starts_at)} ${formatTime(c.starts_at)} – ${formatDate(c.ends_at)} ${formatTime(c.ends_at)}`;
        }

        const [y, m, day] = c.ends_at.slice(0, 10).split('-').map(Number);
        const last = new Date(y, m - 1, day - 1);
        const lastIso = `${last.getFullYear()}-${String(last.getMonth() + 1).padStart(2, '0')}-${String(last.getDate()).padStart(2, '0')}`;

        return lastIso === c.starts_at.slice(0, 10)
            ? formatDate(c.starts_at, { weekday: 'short' })
            : `${formatDate(c.starts_at)} – ${formatDate(lastIso)}`;
    };

    return (
        <div className="divide-y rounded-lg border bg-card">
            {closures.map((c) => (
                <div key={c.id} className="flex items-center gap-3 p-3 text-sm">
                    <div className="min-w-0 flex-1">
                        <p className="font-medium">{describe(c)}</p>
                        <p className="text-xs text-muted-foreground">
                            {[
                                c.resource ?? c.type ?? t('Celotno podjetje'),
                                c.reason,
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    </div>
                    {canEdit && (
                        <Button
                            size="icon"
                            variant="ghost"
                            aria-label={t('Izbriši zaprtje')}
                            onClick={() =>
                                confirm(t('Izbrišem zaprtje?')) &&
                                router.delete(destroy.url(c.id), {
                                    preserveScroll: true,
                                })
                            }
                        >
                            <Trash2 className="size-4" />
                        </Button>
                    )}
                </div>
            ))}
        </div>
    );
}

import { Clock, Loader2 } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import ChoiceChip from '@/components/booking/choice-chip';
import MonthGrid from '@/components/booking/month-grid';
import type { PickerProps } from '@/components/booking/types';
import { useAvailability } from '@/components/booking/use-availability';
import { formatPrice } from '@/components/offer/form';
import {
    endOfMonth,
    formatLongDate,
    parseDate,
    startOfMonth,
    toIsoDate,
} from '@/lib/dates';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type DayData = {
    date: string;
    slots: { time: string; resource_ids: number[] }[];
};

/** Storitve: izbira storitve, izvajalca (ali kdorkoli), dneva in prostega začetka. */
export default function ServicePicker({
    type,
    availabilityUrl,
    resources,
    services,
    today,
    lastBookableDate,
    onChange,
    reloadKey,
}: PickerProps) {
    const [serviceId, setServiceId] = useState<number | null>(
        services.length === 1 ? services[0].id : null,
    );
    const [resourceId, setResourceId] = useState<number | null>(null);
    const [month, setMonth] = useState(() => startOfMonth(parseDate(today)));
    const [date, setDate] = useState<string | null>(null);
    const [time, setTime] = useState<string | null>(null);

    const service = services.find((s) => s.id === serviceId) ?? null;
    const mustPickResource = type.resource_selection === 'customer';
    const performers = useMemo(
        () =>
            service
                ? resources.filter(
                      (r) =>
                          service.resource_ids.length === 0 ||
                          service.resource_ids.includes(r.id),
                  )
                : [],
        [service, resources],
    );

    const from = toIsoDate(month < parseDate(today) ? parseDate(today) : month);
    const monthEnd = endOfMonth(month);
    const to = toIsoDate(
        monthEnd > parseDate(lastBookableDate)
            ? parseDate(lastBookableDate)
            : monthEnd,
    );
    const ready =
        service !== null && (!mustPickResource || resourceId !== null);

    const { data, loading } = useAvailability<{ days: DayData[] }>(
        availabilityUrl,
        ready && from <= to
            ? { service_id: service.id, resource_id: resourceId, from, to }
            : null,
        reloadKey,
    );

    const days = useMemo(
        () =>
            Object.fromEntries(
                (data?.days ?? []).map((d) => [d.date, d.slots]),
            ) as Record<string, DayData['slots']>,
        [data],
    );
    const slots = date ? (days[date] ?? []) : [];

    // Izbrana ura ni več prosta (po ponovnem nalaganju)
    useEffect(() => {
        if (time && date && data && !slots.find((s) => s.time === time)) {
            setTime(null);
        }
    }, [data]); // eslint-disable-line react-hooks/exhaustive-deps

    useEffect(() => {
        if (!service || !date || !time) {
            onChange(null);

            return;
        }

        const performer = resources.find((r) => r.id === resourceId);
        onChange({
            payload: {
                service_id: service.id,
                resource_id: resourceId,
                date,
                time,
            },
            summary: {
                lines: [
                    t(':name (:duration_minutes min)', {
                        name: service.name,
                        duration_minutes: service.duration_minutes,
                    }),
                    `${formatLongDate(date)}, ${time}`,
                    performer
                        ? `${type.resource_label}: ${performer.name}`
                        : t('Kdorkoli prost'),
                ],
                price: service.price,
            },
        });
    }, [serviceId, resourceId, date, time]); // eslint-disable-line react-hooks/exhaustive-deps

    const reset = () => {
        setDate(null);
        setTime(null);
    };

    return (
        <div className="space-y-6">
            <section>
                <h3 className="mb-2 text-sm font-semibold">
                    {t('1. Storitev')}
                </h3>
                <div className="grid gap-2 sm:grid-cols-2">
                    {services.map((s) => (
                        <button
                            key={s.id}
                            type="button"
                            onClick={() => {
                                setServiceId(s.id);
                                setResourceId(null);
                                reset();
                            }}
                            className={cn(
                                'rounded-lg border bg-card p-3 text-left transition',
                                s.id === serviceId
                                    ? 'border-primary ring-2 ring-primary/30'
                                    : 'hover:border-primary/50',
                            )}
                        >
                            <span className="flex items-start justify-between gap-2">
                                <span className="font-medium">{s.name}</span>
                                {s.price !== null && (
                                    <span className="text-sm font-semibold">
                                        {formatPrice(s.price)}
                                    </span>
                                )}
                            </span>
                            <span className="mt-1 inline-flex items-center gap-1 text-xs text-muted-foreground">
                                <Clock className="size-3" />
                                {t(':count min', { count: s.duration_minutes })}
                            </span>
                            {s.description && (
                                <span className="mt-1 block text-xs text-muted-foreground">
                                    {s.description}
                                </span>
                            )}
                        </button>
                    ))}
                </div>
                {services.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        {t('Ta ponudba še nima storitev.')}
                    </p>
                )}
            </section>

            {service && performers.length > 0 && (
                <section>
                    <h3 className="mb-2 text-sm font-semibold">
                        2. {type.resource_label}
                    </h3>
                    <div className="flex flex-wrap gap-2">
                        {!mustPickResource && (
                            <ChoiceChip
                                selected={resourceId === null}
                                onClick={() => {
                                    setResourceId(null);
                                    reset();
                                }}
                            >
                                {t('Kdorkoli prost')}
                            </ChoiceChip>
                        )}
                        {performers.map((r) => (
                            <ChoiceChip
                                key={r.id}
                                selected={r.id === resourceId}
                                onClick={() => {
                                    setResourceId(r.id);
                                    reset();
                                }}
                            >
                                {r.name}
                            </ChoiceChip>
                        ))}
                    </div>
                </section>
            )}

            {ready && (
                <section>
                    <h3 className="mb-2 flex items-center gap-2 text-sm font-semibold">
                        {t('3. Dan in ura')}
                        {loading && (
                            <Loader2 className="size-4 animate-spin text-muted-foreground" />
                        )}
                    </h3>
                    <div className="grid gap-6 md:grid-cols-[minmax(0,320px)_1fr]">
                        <MonthGrid
                            month={month}
                            onMonthChange={setMonth}
                            minMonth={parseDate(today)}
                            maxMonth={parseDate(lastBookableDate)}
                            loading={loading}
                            onSelect={(iso) => {
                                setDate(iso);
                                setTime(null);
                            }}
                            dayState={(iso) => {
                                const has = (days[iso]?.length ?? 0) > 0;

                                return {
                                    disabled: !has,
                                    available: has,
                                    selected: iso === date,
                                };
                            }}
                        />
                        <div>
                            {!date && (
                                <p className="text-sm text-muted-foreground">
                                    {t(
                                        'Izberite dan s prostimi termini (označen s piko).',
                                    )}
                                </p>
                            )}
                            {date && (
                                <>
                                    <p className="mb-2 text-sm font-medium">
                                        {formatLongDate(date)}
                                    </p>
                                    <div className="grid grid-cols-3 gap-2 sm:grid-cols-4">
                                        {slots.map((s) => (
                                            <ChoiceChip
                                                key={s.time}
                                                selected={s.time === time}
                                                onClick={() => setTime(s.time)}
                                                className="tabular-nums"
                                            >
                                                {s.time}
                                            </ChoiceChip>
                                        ))}
                                    </div>
                                    {slots.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            {t('Ta dan ni prostih terminov.')}
                                        </p>
                                    )}
                                </>
                            )}
                        </div>
                    </div>
                </section>
            )}
        </div>
    );
}

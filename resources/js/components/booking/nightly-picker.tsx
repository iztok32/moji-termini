import { Loader2, Users } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import ChoiceChip from '@/components/booking/choice-chip';
import MonthGrid from '@/components/booking/month-grid';
import type { PickerProps } from '@/components/booking/types';
import { useAvailability } from '@/components/booking/use-availability';
import { formatPrice } from '@/components/offer/form';
import {
    addDays,
    daysBetween,
    endOfMonth,
    formatLongDate,
    parseDate,
    plural,
    startOfMonth,
    toIsoDate,
} from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { PickerResource } from '@/types/booking';
import { lt, t } from '@/lib/i18n';

type NightlyAvailability = {
    unit: 'night' | 'day';
    check_in: string;
    check_out: string;
    min_units: number;
    max_units: number | null;
    resources: (Omit<PickerResource, 'color' | 'capacity'> & {
        blocked: string[];
    })[];
};

const NIGHTS = lt('noč|noči|noči|noči');
const DAYS = lt('dan|dneva|dnevi|dni');

/**
 * Dnevi / nočitve: izbira vira (sobe, hiške, avta) in obdobja v dvomesečnem koledarju.
 * Pri nočitvah je dan odhoda lahko dan prihoda drugega gosta.
 */
export default function NightlyPicker({
    type,
    availabilityUrl,
    resources,
    today,
    lastBookableDate,
    onChange,
    reloadKey,
}: PickerProps) {
    const nights = type.nightly_unit === 'night';
    const mustPick = type.resource_selection === 'customer';
    const [resourceId, setResourceId] = useState<number | null>(
        mustPick && resources.length === 1 ? resources[0].id : null,
    );
    const [month, setMonth] = useState(() => startOfMonth(parseDate(today)));
    const [start, setStart] = useState<string | null>(null);
    const [end, setEnd] = useState<string | null>(null);
    const [guests, setGuests] = useState(1);

    const from = toIsoDate(month < parseDate(today) ? parseDate(today) : month);
    const to = toIsoDate(
        endOfMonth(new Date(month.getFullYear(), month.getMonth() + 1, 1)),
    );
    const { data, loading } = useAvailability<NightlyAvailability>(
        availabilityUrl,
        { from, to },
        reloadKey,
    );

    const blockedSets = useMemo(
        () =>
            Object.fromEntries(
                (data?.resources ?? []).map((r) => [r.id, new Set(r.blocked)]),
            ) as Record<number, Set<string>>,
        [data],
    );
    const candidates = (data?.resources ?? []).filter((r) =>
        mustPick ? r.id === resourceId : !resourceId || r.id === resourceId,
    );

    const units = (a: string, b: string) =>
        nights ? daysBetween(a, b) : daysBetween(a, b) + 1;
    const unitDates = (a: string, b: string) =>
        Array.from({ length: Math.max(0, units(a, b)) }, (_, i) =>
            toIsoDate(addDays(parseDate(a), i)),
        );
    const freeFor = (rid: number, dates: string[]) =>
        dates.every((d) => !blockedSets[rid]?.has(d));
    const canStart = (iso: string) =>
        iso >= today &&
        iso <= lastBookableDate &&
        candidates.some((r) => freeFor(r.id, [iso]));
    const validRange = (a: string, b: string) => {
        const n = units(a, b);

        if (
            n < 1 ||
            n < type.min_units ||
            (type.max_units && n > type.max_units)
        ) {
            return false;
        }

        return candidates.some((r) => freeFor(r.id, unitDates(a, b)));
    };

    // Ob spremembi vira ali po ponovnem nalaganju preveri, ali je obdobje še prosto
    useEffect(() => {
        if (start && end && data && !validRange(start, end)) {
            setEnd(null);
        }
    }, [data, resourceId]); // eslint-disable-line react-hooks/exhaustive-deps

    const freeResource =
        start && end
            ? candidates.find((r) => freeFor(r.id, unitDates(start, end)))
            : undefined;
    const chosen = resourceId
        ? resources.find((r) => r.id === resourceId)
        : freeResource;
    const maxGuests =
        chosen?.max_guests ??
        Math.max(1, ...resources.map((r) => r.max_guests ?? 1));

    useEffect(() => {
        if (!start || !end || (mustPick && !resourceId) || !freeResource) {
            onChange(null);

            return;
        }

        const n = units(start, end);
        onChange({
            payload: {
                resource_id: resourceId,
                start_date: start,
                end_date: end,
                quantity: guests,
            },
            summary: {
                lines: [
                    ...(chosen && resourceId ? [chosen.name] : []),
                    `${formatLongDate(start)} ${type.check_in_time}`,
                    `→ ${formatLongDate(end)} ${type.check_out_time}`,
                    plural(n, nights ? NIGHTS : DAYS),
                    ...(maxGuests > 1
                        ? [plural(guests, 'oseba|osebi|osebe|oseb')]
                        : []),
                ],
                price:
                    freeResource.price !== null ? freeResource.price * n : null,
            },
        });
    }, [start, end, resourceId, guests, data]); // eslint-disable-line react-hooks/exhaustive-deps

    const select = (iso: string) => {
        if (start && !end && iso >= start && validRange(start, iso)) {
            setEnd(iso);
        } else if (canStart(iso)) {
            setStart(iso);
            setEnd(null);
        }
    };

    return (
        <div className="space-y-6">
            {resources.length > 1 && (
                <section>
                    <h3 className="mb-2 text-sm font-semibold">
                        {type.resource_label}
                    </h3>
                    <div className="grid gap-3 sm:grid-cols-2">
                        {!mustPick && (
                            <button
                                type="button"
                                onClick={() => setResourceId(null)}
                                className={cn(
                                    'rounded-lg border bg-card p-3 text-left text-sm font-medium',
                                    resourceId === null
                                        ? 'border-primary ring-2 ring-primary/30'
                                        : 'hover:border-primary/50',
                                )}
                            >
                                {t('Kateri koli prost')}
                            </button>
                        )}
                        {resources.map((r) => (
                            <button
                                key={r.id}
                                type="button"
                                onClick={() => setResourceId(r.id)}
                                className={cn(
                                    'flex gap-3 rounded-lg border bg-card p-3 text-left transition',
                                    r.id === resourceId
                                        ? 'border-primary ring-2 ring-primary/30'
                                        : 'hover:border-primary/50',
                                )}
                            >
                                {r.photos.length > 0 && (
                                    <img
                                        src={r.photos[0].thumb_url}
                                        alt=""
                                        loading="lazy"
                                        className="size-14 shrink-0 rounded-md object-cover"
                                    />
                                )}
                                <span className="flex min-w-0 flex-1 flex-col">
                                    <span className="flex items-start justify-between gap-2">
                                        <span className="font-medium">
                                            {r.name}
                                        </span>
                                        {r.price !== null && (
                                            <span className="text-sm font-semibold whitespace-nowrap">
                                                {formatPrice(r.price)}
                                                <span className="text-xs font-normal text-muted-foreground">
                                                    /
                                                    {nights
                                                        ? t('noč')
                                                        : t('dan')}
                                                </span>
                                            </span>
                                        )}
                                    </span>
                                    {r.max_guests && (
                                        <span className="mt-0.5 inline-flex items-center gap-1 text-xs text-muted-foreground">
                                            <Users className="size-3" />
                                            {t('do :count', {
                                                count: r.max_guests,
                                            })}
                                        </span>
                                    )}
                                    {r.properties.length > 0 && (
                                        <span className="mt-1 text-xs text-muted-foreground">
                                            {r.properties
                                                .map(
                                                    (p) =>
                                                        `${p.label}: ${p.value}`,
                                                )
                                                .join(' · ')}
                                        </span>
                                    )}
                                </span>
                            </button>
                        ))}
                    </div>
                </section>
            )}

            {(!mustPick || resourceId) && (
                <section>
                    <h3 className="mb-1 flex items-center gap-2 text-sm font-semibold">
                        {nights
                            ? t('Prihod in odhod')
                            : t('Prevzem in vrnitev')}
                        {loading && (
                            <Loader2 className="size-4 animate-spin text-muted-foreground" />
                        )}
                    </h3>
                    <p className="mb-3 text-xs text-muted-foreground">
                        {!start || end
                            ? nights
                                ? t('Izberite dan prihoda.')
                                : t('Izberite dan prevzema.')
                            : nights
                              ? t('Zdaj izberite dan odhoda.')
                              : t('Zdaj izberite dan vrnitve.')}{' '}
                        {nights
                            ? t(
                                  'Prihod od :check_in_time, odhod do :check_out_time.',
                                  {
                                      check_in_time: type.check_in_time,
                                      check_out_time: type.check_out_time,
                                  },
                              )
                            : t(
                                  'Prevzem ob :check_in_time, vrnitev do :check_out_time.',
                                  {
                                      check_in_time: type.check_in_time,
                                      check_out_time: type.check_out_time,
                                  },
                              )}
                        {type.min_units > 1 &&
                            ` ${t('Najmanj :count.', { count: plural(type.min_units, nights ? NIGHTS : DAYS) })}`}
                    </p>
                    <MonthGrid
                        months={2}
                        month={month}
                        onMonthChange={setMonth}
                        minMonth={parseDate(today)}
                        maxMonth={parseDate(lastBookableDate)}
                        loading={loading}
                        onSelect={select}
                        dayState={(iso) => {
                            const isEndCandidate =
                                !!start &&
                                !end &&
                                iso >= start &&
                                validRange(start, iso);
                            const startable = canStart(iso);

                            return {
                                selected: iso === start || iso === end,
                                inRange:
                                    !!start &&
                                    !!end &&
                                    iso > start &&
                                    iso < end,
                                disabled: !isEndCandidate && !startable,
                                blocked:
                                    !!data &&
                                    iso >= today &&
                                    !startable &&
                                    !isEndCandidate,
                            };
                        }}
                    />
                </section>
            )}

            {start && end && maxGuests > 1 && (
                <section>
                    <h3 className="mb-2 text-sm font-semibold">
                        {t('Število oseb')}
                    </h3>
                    <div className="flex flex-wrap gap-2">
                        {Array.from({ length: maxGuests }, (_, i) => i + 1).map(
                            (n) => (
                                <ChoiceChip
                                    key={n}
                                    selected={n === guests}
                                    onClick={() => setGuests(n)}
                                    className="min-w-10"
                                >
                                    {n}
                                </ChoiceChip>
                            ),
                        )}
                    </div>
                </section>
            )}

            {start && end && !freeResource && data && (
                <p className="text-sm text-destructive">
                    {t('Za izbrane dneve ni prostega vira.')}
                </p>
            )}
        </div>
    );
}

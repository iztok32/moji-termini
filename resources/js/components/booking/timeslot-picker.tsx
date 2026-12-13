import {
    ChevronLeft,
    ChevronRight,
    Loader2,
    UserRound,
    Users,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import ChoiceChip from '@/components/booking/choice-chip';
import type { PickerProps } from '@/components/booking/types';
import { useAvailability } from '@/components/booking/use-availability';
import { formatPrice } from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import {
    addDays,
    formatDate,
    formatLongDate,
    parseDate,
    plural,
    startOfWeek,
    toIsoDate,
} from '@/lib/dates';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type Occurrence = {
    key: string;
    timeslot_id: number;
    name: string;
    description: string | null;
    date: string;
    start: string;
    end: string;
    capacity: number | null;
    booked: number;
    remaining: number | null;
    price: number | null;
    status: 'open' | 'full' | 'closed' | 'past' | 'unavailable';
    staff: string[];
    resources?: { id: number; name: string; available: boolean }[];
};

/** Termini s kapaciteto: tedenski pregled terminov, izbira termina in po potrebi vira. */
export default function TimeslotPicker({
    type,
    availabilityUrl,
    today,
    lastBookableDate,
    onChange,
    reloadKey,
}: PickerProps) {
    const [weekStart, setWeekStart] = useState(() =>
        startOfWeek(parseDate(today)),
    );
    const [selectedKey, setSelectedKey] = useState<string | null>(null);
    const [resourceId, setResourceId] = useState<number | null>(null);
    const [quantity, setQuantity] = useState(1);

    const from = toIsoDate(weekStart);
    const to = toIsoDate(addDays(weekStart, 6));
    const { data, loading } = useAvailability<{ occurrences: Occurrence[] }>(
        availabilityUrl,
        { from, to },
        reloadKey,
    );

    const occurrences = useMemo(() => data?.occurrences ?? [], [data]);
    const selected = occurrences.find((o) => o.key === selectedKey) ?? null;
    // Osebje lahko vir izbere vedno, ko ga termin uporablja
    const pickResource = (selected?.resources?.length ?? 0) > 0;
    const mustPickResource =
        pickResource && type.resource_selection === 'customer';

    // Po ponovnem nalaganju preveri, ali je izbira še veljavna
    useEffect(() => {
        if (selected && selected.status !== 'open') {
            setSelectedKey(null);
        }

        if (
            selected &&
            resourceId &&
            !selected.resources?.find((r) => r.id === resourceId && r.available)
        ) {
            setResourceId(null);
        }
    }, [data]); // eslint-disable-line react-hooks/exhaustive-deps

    useEffect(() => {
        if (!selected || (mustPickResource && !resourceId)) {
            onChange(null);

            return;
        }

        const resource = selected.resources?.find((r) => r.id === resourceId);
        onChange({
            payload: {
                timeslot_id: selected.timeslot_id,
                date: selected.date,
                resource_id: resourceId,
                quantity,
            },
            summary: {
                lines: [
                    selected.name,
                    `${formatLongDate(selected.date)}, ${selected.start}–${selected.end}`,
                    ...(resource
                        ? [`${type.resource_label}: ${resource.name}`]
                        : []),
                    ...(quantity > 1
                        ? [plural(quantity, 'mesto|mesti|mesta|mest')]
                        : []),
                ],
                price:
                    selected.price !== null ? selected.price * quantity : null,
            },
        });
    }, [selectedKey, resourceId, quantity, data]); // eslint-disable-line react-hooks/exhaustive-deps

    const byDay = useMemo(
        () =>
            Array.from({ length: 7 }, (_, i) => {
                const date = toIsoDate(addDays(weekStart, i));

                return {
                    date,
                    items: occurrences.filter((o) => o.date === date),
                };
            }),
        [occurrences, weekStart],
    );

    const canPrev = weekStart > startOfWeek(parseDate(today));
    const canNext = addDays(weekStart, 7) <= parseDate(lastBookableDate);
    const maxQty = Math.min(
        type.max_quantity_per_booking,
        selected?.remaining ?? type.max_quantity_per_booking,
    );

    return (
        <div className="space-y-5">
            <div className="flex items-center justify-between gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    disabled={!canPrev}
                    onClick={() => setWeekStart(addDays(weekStart, -7))}
                    aria-label={t('Prejšnji teden')}
                >
                    <ChevronLeft className="size-4" />
                </Button>
                <div className="flex items-center gap-2 text-sm font-medium">
                    {loading && (
                        <Loader2 className="size-4 animate-spin text-muted-foreground" />
                    )}
                    {formatDate(from, {
                        day: 'numeric',
                        month: 'short',
                        year: undefined,
                    })}{' '}
                    – {formatDate(to, { day: 'numeric', month: 'short' })}
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    disabled={!canNext}
                    onClick={() => setWeekStart(addDays(weekStart, 7))}
                    aria-label={t('Naslednji teden')}
                >
                    <ChevronRight className="size-4" />
                </Button>
            </div>

            <div className={cn('space-y-3', loading && !data && 'opacity-50')}>
                {byDay.every((d) => d.items.length === 0) && !loading && (
                    <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                        {t('Ta teden ni terminov.')}
                    </p>
                )}
                {byDay
                    .filter((d) => d.items.length > 0)
                    .map((day) => (
                        <div key={day.date}>
                            <p className="mb-1.5 text-sm font-semibold">
                                {formatLongDate(day.date)}
                            </p>
                            <div className="grid gap-2 sm:grid-cols-2">
                                {day.items.map((o) => {
                                    const open = o.status === 'open';
                                    const isSelected = o.key === selectedKey;

                                    return (
                                        <button
                                            key={o.key}
                                            type="button"
                                            disabled={!open}
                                            onClick={() => {
                                                setSelectedKey(o.key);
                                                setResourceId(null);
                                                setQuantity(1);
                                            }}
                                            className={cn(
                                                'flex flex-col rounded-lg border bg-card p-3 text-left transition',
                                                isSelected
                                                    ? 'border-primary ring-2 ring-primary/30'
                                                    : open &&
                                                          'hover:border-primary/50',
                                                !open &&
                                                    'cursor-not-allowed opacity-60',
                                            )}
                                        >
                                            <span className="flex items-center justify-between gap-2">
                                                <span className="font-semibold tabular-nums">
                                                    {o.start}–{o.end}
                                                </span>
                                                <SlotStatus o={o} />
                                            </span>
                                            <span className="mt-0.5 text-sm">
                                                {o.name}
                                            </span>
                                            <span className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-muted-foreground">
                                                {o.capacity !== null && (
                                                    <span className="inline-flex items-center gap-1">
                                                        <Users className="size-3" />
                                                        {o.booked}/{o.capacity}
                                                    </span>
                                                )}
                                                {o.staff.length > 0 && (
                                                    <span className="inline-flex items-center gap-1">
                                                        <UserRound className="size-3" />
                                                        {o.staff.join(', ')}
                                                    </span>
                                                )}
                                                {o.price !== null && (
                                                    <span>
                                                        {formatPrice(o.price)}
                                                    </span>
                                                )}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    ))}
            </div>

            {selected && pickResource && (
                <div>
                    <p className="mb-2 text-sm font-semibold">
                        {type.resource_label}
                        {!mustPickResource && (
                            <span className="font-normal text-muted-foreground">
                                {' '}
                                {t('(neobvezno)')}
                            </span>
                        )}
                    </p>
                    <div className="flex flex-wrap gap-2">
                        {!mustPickResource && (
                            <ChoiceChip
                                selected={resourceId === null}
                                onClick={() => setResourceId(null)}
                            >
                                {t('Samodejno')}
                            </ChoiceChip>
                        )}
                        {selected.resources!.map((r) => (
                            <ChoiceChip
                                key={r.id}
                                selected={r.id === resourceId}
                                disabled={!r.available}
                                onClick={() => setResourceId(r.id)}
                                title={
                                    r.available ? undefined : t('Ni na voljo')
                                }
                            >
                                {r.name}
                            </ChoiceChip>
                        ))}
                    </div>
                </div>
            )}

            {selected && type.max_quantity_per_booking > 1 && (
                <div>
                    <p className="mb-2 text-sm font-semibold">
                        {t('Število mest')}
                    </p>
                    <div className="flex flex-wrap gap-2">
                        {Array.from(
                            { length: Math.max(1, maxQty) },
                            (_, i) => i + 1,
                        ).map((n) => (
                            <ChoiceChip
                                key={n}
                                selected={n === quantity}
                                onClick={() => setQuantity(n)}
                                className="min-w-10"
                            >
                                {n}
                            </ChoiceChip>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}

function SlotStatus({ o }: { o: Occurrence }) {
    const base = 'rounded px-1.5 py-0.5 text-[11px] font-medium';

    if (o.status === 'full') {
        return (
            <span
                className={cn(
                    base,
                    'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
                )}
            >
                {t('Zasedeno')}
            </span>
        );
    }

    if (o.status === 'closed') {
        return (
            <span className={cn(base, 'bg-muted text-muted-foreground')}>
                {t('Zaprto')}
            </span>
        );
    }

    if (o.status !== 'open') {
        return (
            <span className={cn(base, 'bg-muted text-muted-foreground')}>
                {t('Ni na voljo')}
            </span>
        );
    }

    if (o.remaining !== null && o.remaining <= 2) {
        return (
            <span
                className={cn(
                    base,
                    'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
                )}
            >
                {t('Še :places', {
                    places: plural(o.remaining, 'mesto|mesti|mesta|mest'),
                })}
            </span>
        );
    }

    return (
        <span
            className={cn(
                base,
                'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
            )}
        >
            {t('Prosto')}
        </span>
    );
}

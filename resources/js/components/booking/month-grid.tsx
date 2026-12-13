import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    addDays,
    formatMonth,
    startOfMonth,
    startOfWeek,
    toIsoDate,
    weekdayNames,
} from '@/lib/dates';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

export type DayState = {
    disabled?: boolean;
    /** Dan je izbran (začetek/konec obdobja ali izbrani dan). */
    selected?: boolean;
    /** Dan je znotraj izbranega obdobja. */
    inRange?: boolean;
    /** Dan ima prosta mesta (zelena pika). */
    available?: boolean;
    /** Dan je zaseden (prečrtan). */
    blocked?: boolean;
    title?: string;
};

type Props = {
    month: Date;
    onMonthChange?: (month: Date) => void;
    dayState: (iso: string) => DayState;
    onSelect: (iso: string) => void;
    minMonth?: Date;
    maxMonth?: Date;
    /** Koliko mesecev prikazati drug ob drugem (na širokem zaslonu). */
    months?: 1 | 2;
    loading?: boolean;
};

/** Mesečni koledar z označevanjem razpoložljivosti in izbire (dan ali obdobje). */
export default function MonthGrid({
    month,
    onMonthChange,
    dayState,
    onSelect,
    minMonth,
    maxMonth,
    months = 1,
    loading,
}: Props) {
    const first = startOfMonth(month);
    const canPrev = !minMonth || first > startOfMonth(minMonth);
    const lastShown = new Date(
        first.getFullYear(),
        first.getMonth() + months - 1,
        1,
    );
    const canNext = !maxMonth || lastShown < startOfMonth(maxMonth);
    const shift = (offset: number) =>
        onMonthChange?.(
            new Date(first.getFullYear(), first.getMonth() + offset, 1),
        );

    return (
        <div className="relative">
            <div className="mb-2 flex items-center justify-between">
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    disabled={!canPrev}
                    onClick={() => shift(-1)}
                    aria-label={t('Prejšnji mesec')}
                >
                    <ChevronLeft className="size-4" />
                </Button>
                <div
                    className={cn(
                        'grid flex-1 gap-6 text-center text-sm font-semibold',
                        months === 2 && 'md:grid-cols-2',
                    )}
                >
                    {Array.from({ length: months }, (_, i) => (
                        <span
                            key={i}
                            className={cn(i > 0 && 'hidden md:block')}
                        >
                            {formatMonth(
                                new Date(
                                    first.getFullYear(),
                                    first.getMonth() + i,
                                    1,
                                ),
                            )}
                        </span>
                    ))}
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    disabled={!canNext}
                    onClick={() => shift(1)}
                    aria-label={t('Naslednji mesec')}
                >
                    <ChevronRight className="size-4" />
                </Button>
            </div>

            <div
                className={cn(
                    'grid gap-6',
                    months === 2 && 'md:grid-cols-2',
                    loading && 'opacity-60',
                )}
            >
                {Array.from({ length: months }, (_, i) => (
                    <Month
                        key={i}
                        month={
                            new Date(
                                first.getFullYear(),
                                first.getMonth() + i,
                                1,
                            )
                        }
                        dayState={dayState}
                        onSelect={onSelect}
                        className={cn(i > 0 && 'hidden md:block')}
                    />
                ))}
            </div>
        </div>
    );
}

function Month({
    month,
    dayState,
    onSelect,
    className,
}: {
    month: Date;
    dayState: Props['dayState'];
    onSelect: Props['onSelect'];
    className?: string;
}) {
    const gridStart = startOfWeek(month);
    const days = Array.from({ length: 42 }, (_, i) => addDays(gridStart, i));
    const todayIso = toIsoDate(new Date());

    return (
        <div className={className}>
            <div className="mb-1 grid grid-cols-7 text-center text-xs text-muted-foreground">
                {weekdayNames().map((d) => (
                    <span key={d} className="py-1">
                        {d}
                    </span>
                ))}
            </div>
            <div className="grid grid-cols-7 gap-y-1">
                {days.map((day) => {
                    const iso = toIsoDate(day);

                    if (day.getMonth() !== month.getMonth()) {
                        return <span key={iso} />;
                    }

                    const s = dayState(iso);

                    return (
                        <button
                            key={iso}
                            type="button"
                            title={s.title}
                            disabled={s.disabled}
                            onClick={() => onSelect(iso)}
                            className={cn(
                                'relative mx-auto flex h-10 w-full items-center justify-center text-sm transition',
                                s.inRange && 'bg-primary/15',
                                !s.selected &&
                                    !s.disabled &&
                                    'rounded-md hover:bg-accent',
                                s.selected &&
                                    'rounded-md bg-primary font-semibold text-primary-foreground',
                                s.disabled && 'cursor-not-allowed opacity-35',
                                s.blocked &&
                                    'line-through decoration-muted-foreground/60',
                                iso === todayIso &&
                                    !s.selected &&
                                    'font-bold text-primary',
                            )}
                        >
                            {day.getDate()}
                            {s.available && !s.selected && (
                                <span className="absolute bottom-1 size-1 rounded-full bg-emerald-500" />
                            )}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}

import { router } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import WorkingHoursController from '@/actions/App/Http/Controllers/Company/WorkingHoursController';
import { selectClass } from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { firstError } from '@/lib/format';
import { WEEKDAYS } from '@/types/offer';
import type { OfferEditProps, WorkingHourRow } from '@/types/offer';
import { t } from '@/lib/i18n';

type Interval = { weekday: number; start_time: string; end_time: string };

const intervalsFor = (rows: WorkingHourRow[], resourceId: number | null) =>
    rows
        .filter((row) => row.resource_id === resourceId)
        .map(({ weekday, start_time, end_time }) => ({
            weekday,
            start_time,
            end_time,
        }));

/**
 * Delovni čas za storitve in urni najem: privzeti za celo ponudbo, vir pa ima lahko svojega
 * (npr. frizer, ki dela samo popoldne).
 */
export default function HoursTab({
    type,
    resources,
    working_hours,
    can,
}: OfferEditProps) {
    const [scope, setScope] = useState<number | null>(null);
    const [intervals, setIntervals] = useState<Interval[]>(() =>
        intervalsFor(working_hours, null),
    );
    const [saving, setSaving] = useState(false);
    const readOnly = !can.edit_hours;
    const ownHours = (resourceId: number) =>
        working_hours.some((row) => row.resource_id === resourceId);

    const changeScope = (value: number | null) => {
        setScope(value);
        setIntervals(intervalsFor(working_hours, value));
    };

    const update = (index: number, patch: Partial<Interval>) =>
        setIntervals(
            intervals.map((interval, i) =>
                i === index ? { ...interval, ...patch } : interval,
            ),
        );

    const save = () => {
        setSaving(true);
        router.put(
            WorkingHoursController.update(type.slug).url,
            { resource_id: scope, hours: intervals },
            {
                preserveScroll: true,
                onError: (errors) => toast.error(firstError(errors)),
                onFinish: () => setSaving(false),
            },
        );
    };

    return (
        <div className="flex max-w-2xl flex-col gap-4">
            <div className="grid gap-1.5">
                <Label htmlFor="hours-scope">{t('Delovni čas za')}</Label>
                <select
                    id="hours-scope"
                    className={selectClass}
                    value={scope ?? ''}
                    onChange={(e) =>
                        changeScope(
                            e.target.value === ''
                                ? null
                                : Number(e.target.value),
                        )
                    }
                >
                    <option value="">{t('Celotno ponudbo (privzeto)')}</option>
                    {resources.map((r) => (
                        <option key={r.id} value={r.id}>
                            {r.name}
                            {ownHours(r.id) ? t(' – lastni delovni čas') : ''}
                        </option>
                    ))}
                </select>
                <p className="text-xs text-muted-foreground">
                    {scope === null
                        ? t(
                              'Velja za vse vire, ki nimajo lastnega delovnega časa.',
                          )
                        : t(
                              'Vir z lastnim delovnim časom ne upošteva privzetega. Brez intervalov uporablja privzetega.',
                          )}
                </p>
            </div>

            <div className="divide-y rounded-xl border">
                {WEEKDAYS.map((day) => {
                    const rows = intervals
                        .map((interval, index) => ({ interval, index }))
                        .filter(
                            ({ interval }) => interval.weekday === day.value,
                        );

                    return (
                        <div
                            key={day.value}
                            className="flex flex-wrap items-start gap-3 p-3"
                        >
                            <span className="w-24 pt-2 text-sm font-medium">
                                {day.label}
                            </span>
                            <div className="flex flex-1 flex-col gap-2">
                                {rows.length === 0 && (
                                    <span className="pt-2 text-sm text-muted-foreground">
                                        {t('Zaprto')}
                                    </span>
                                )}
                                {rows.map(({ interval, index }) => (
                                    <div
                                        key={index}
                                        className="flex items-center gap-2"
                                    >
                                        <Input
                                            type="time"
                                            className="w-32"
                                            disabled={readOnly}
                                            value={interval.start_time}
                                            onChange={(e) =>
                                                update(index, {
                                                    start_time: e.target.value,
                                                })
                                            }
                                        />
                                        <span>–</span>
                                        <Input
                                            type="time"
                                            className="w-32"
                                            disabled={readOnly}
                                            value={interval.end_time}
                                            onChange={(e) =>
                                                update(index, {
                                                    end_time: e.target.value,
                                                })
                                            }
                                        />
                                        {!readOnly && (
                                            <Button
                                                type="button"
                                                size="icon"
                                                variant="ghost"
                                                aria-label={t('Odstrani')}
                                                onClick={() =>
                                                    setIntervals(
                                                        intervals.filter(
                                                            (_, i) =>
                                                                i !== index,
                                                        ),
                                                    )
                                                }
                                            >
                                                <X />
                                            </Button>
                                        )}
                                    </div>
                                ))}
                            </div>
                            {!readOnly && (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    onClick={() =>
                                        setIntervals([
                                            ...intervals,
                                            {
                                                weekday: day.value,
                                                start_time: '08:00',
                                                end_time: '16:00',
                                            },
                                        ])
                                    }
                                >
                                    <Plus />
                                    {t('Interval')}
                                </Button>
                            )}
                        </div>
                    );
                })}
            </div>

            {!readOnly && (
                <div>
                    <Button onClick={save} disabled={saving}>
                        {t('Shrani delovni čas')}
                    </Button>
                </div>
            )}
        </div>
    );
}

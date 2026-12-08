import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import TimeslotController from '@/actions/App/Http/Controllers/Company/TimeslotController';
import {
    CheckRow,
    Field,
    formatPrice,
    MultiCheck,
    numberOrNull,
} from '@/components/offer/form';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { firstError, formatDate } from '@/lib/format';
import { WEEKDAYS } from '@/types/offer';
import type { OfferEditProps, OfferTimeslot } from '@/types/offer';

const dayNames = (days: number[]) =>
    WEEKDAYS.filter((d) => days.includes(d.value))
        .map((d) => d.short)
        .join(', ');

/** Ponavljajoči se termini s kapaciteto (ure jahanja, vadbe, delavnice). */
export default function TimeslotsTab(props: OfferEditProps) {
    const { timeslots, staff, can } = props;
    const [editing, setEditing] = useState<OfferTimeslot | 'new' | null>(null);

    const destroy = (timeslot: OfferTimeslot) => {
        if (confirm(`Izbrišem termin ${timeslot.name}?`)) {
            router.delete(TimeslotController.destroy(timeslot.id).url, {
                preserveScroll: true,
                onError: (errors) => toast.error(firstError(errors)),
            });
        }
    };

    return (
        <div className="flex flex-col gap-4">
            <div className="flex items-center justify-between gap-4">
                <p className="text-sm text-muted-foreground">
                    Termini se ponavljajo vsak teden na izbrane dneve. Stranke
                    se prijavijo, dokler je prostih mest.
                </p>
                {can.edit && (
                    <Button size="sm" onClick={() => setEditing('new')}>
                        <Plus />
                        Dodaj termin
                    </Button>
                )}
            </div>

            {timeslots.length === 0 ? (
                <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                    Ni še terminov.
                </div>
            ) : (
                <div className="divide-y rounded-xl border">
                    {timeslots.map((timeslot) => (
                        <div
                            key={timeslot.id}
                            className="flex items-start gap-3 p-3"
                        >
                            <div className="min-w-0 flex-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-medium">
                                        {timeslot.name}
                                    </span>
                                    {!timeslot.is_active && (
                                        <Badge variant="secondary">
                                            Izklopljen
                                        </Badge>
                                    )}
                                </div>
                                <p className="flex flex-wrap gap-x-4 text-xs text-muted-foreground">
                                    <span>
                                        {dayNames(timeslot.weekdays)}{' '}
                                        {timeslot.start_time}–
                                        {timeslot.end_time}
                                    </span>
                                    <span>
                                        Mest:{' '}
                                        {timeslot.capacity ?? 'brez omejitve'}
                                    </span>
                                    <span>{formatPrice(timeslot.price)}</span>
                                    {(timeslot.valid_from ||
                                        timeslot.valid_to) && (
                                        <span>
                                            Velja{' '}
                                            {timeslot.valid_from &&
                                                `od ${formatDate(timeslot.valid_from)} `}
                                            {timeslot.valid_to &&
                                                `do ${formatDate(timeslot.valid_to)}`}
                                        </span>
                                    )}
                                    {timeslot.staff_ids.length > 0 && (
                                        <span>
                                            Vodi:{' '}
                                            {staff
                                                .filter((s) =>
                                                    timeslot.staff_ids.includes(
                                                        s.id,
                                                    ),
                                                )
                                                .map((s) => s.name)
                                                .join(', ')}
                                        </span>
                                    )}
                                </p>
                            </div>
                            {can.edit && (
                                <div className="flex gap-1">
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        aria-label="Uredi"
                                        onClick={() => setEditing(timeslot)}
                                    >
                                        <Pencil />
                                    </Button>
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        aria-label="Izbriši"
                                        onClick={() => destroy(timeslot)}
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            )}
                        </div>
                    ))}
                </div>
            )}

            {editing && (
                <TimeslotDialog
                    {...props}
                    timeslot={editing === 'new' ? null : editing}
                    onClose={() => setEditing(null)}
                />
            )}
        </div>
    );
}

function TimeslotDialog({
    type,
    resources,
    staff,
    timeslot,
    onClose,
}: OfferEditProps & { timeslot: OfferTimeslot | null; onClose: () => void }) {
    const form = useForm({
        name: timeslot?.name ?? '',
        description: timeslot?.description ?? '',
        weekdays: timeslot?.weekdays ?? ([] as number[]),
        start_time: timeslot?.start_time ?? '17:00',
        end_time: timeslot?.end_time ?? '18:00',
        valid_from: timeslot?.valid_from ?? '',
        valid_to: timeslot?.valid_to ?? '',
        capacity: timeslot?.capacity ?? null,
        price: timeslot?.price ?? null,
        is_active: timeslot?.is_active ?? true,
        resource_ids: timeslot?.resource_ids ?? ([] as number[]),
        staff_ids: timeslot?.staff_ids ?? ([] as number[]),
    });
    const d = form.data;
    const e = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            valid_from: data.valid_from || null,
            valid_to: data.valid_to || null,
        }));
        const options = { preserveScroll: true, onSuccess: onClose };

        if (timeslot) {
            form.put(TimeslotController.update(timeslot.id).url, options);
        } else {
            form.post(TimeslotController.store(type.slug).url, options);
        }
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {timeslot ? timeslot.name : 'Nov termin'}
                        </DialogTitle>
                    </DialogHeader>

                    <Field label="Ime" htmlFor="t-name" error={e.name}>
                        <Input
                            id="t-name"
                            value={d.name}
                            onChange={(ev) =>
                                form.setData('name', ev.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Opis"
                        htmlFor="t-description"
                        error={e.description}
                    >
                        <Textarea
                            id="t-description"
                            rows={2}
                            value={d.description}
                            onChange={(ev) =>
                                form.setData('description', ev.target.value)
                            }
                        />
                    </Field>
                    <Field label="Dnevi v tednu" error={e.weekdays}>
                        <MultiCheck
                            options={WEEKDAYS.map((w) => ({
                                value: w.value,
                                label: w.short,
                            }))}
                            value={d.weekdays}
                            onChange={(v) => form.setData('weekdays', v)}
                        />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Začetek"
                            htmlFor="t-start"
                            error={e.start_time}
                        >
                            <Input
                                id="t-start"
                                type="time"
                                value={d.start_time}
                                onChange={(ev) =>
                                    form.setData('start_time', ev.target.value)
                                }
                            />
                        </Field>
                        <Field label="Konec" htmlFor="t-end" error={e.end_time}>
                            <Input
                                id="t-end"
                                type="time"
                                value={d.end_time}
                                onChange={(ev) =>
                                    form.setData('end_time', ev.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Število mest"
                            htmlFor="t-capacity"
                            error={e.capacity}
                            hint="Prazno = brez omejitve."
                        >
                            <Input
                                id="t-capacity"
                                type="number"
                                min={1}
                                value={d.capacity ?? ''}
                                onChange={(ev) =>
                                    form.setData(
                                        'capacity',
                                        numberOrNull(ev.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Cena na osebo (€)"
                            htmlFor="t-price"
                            error={e.price}
                        >
                            <Input
                                id="t-price"
                                type="number"
                                min={0}
                                step="0.01"
                                value={d.price ?? ''}
                                onChange={(ev) =>
                                    form.setData(
                                        'price',
                                        numberOrNull(ev.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label="Velja od"
                            htmlFor="t-from"
                            error={e.valid_from}
                        >
                            <Input
                                id="t-from"
                                type="date"
                                value={d.valid_from}
                                onChange={(ev) =>
                                    form.setData('valid_from', ev.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Velja do"
                            htmlFor="t-to"
                            error={e.valid_to}
                        >
                            <Input
                                id="t-to"
                                type="date"
                                value={d.valid_to}
                                onChange={(ev) =>
                                    form.setData('valid_to', ev.target.value)
                                }
                            />
                        </Field>
                    </div>
                    {resources.length > 0 && (
                        <Field
                            label={`Na voljo (${type.resource_label_display.toLowerCase()})`}
                            hint={
                                d.resource_ids.length === 0
                                    ? 'Brez izbire so na voljo vsi viri.'
                                    : undefined
                            }
                        >
                            <MultiCheck
                                options={resources.map((r) => ({
                                    value: r.id,
                                    label: r.name,
                                }))}
                                value={d.resource_ids}
                                onChange={(v) =>
                                    form.setData('resource_ids', v)
                                }
                            />
                        </Field>
                    )}
                    {staff.length > 0 && (
                        <Field label="Termin vodi">
                            <MultiCheck
                                options={staff.map((s) => ({
                                    value: s.id,
                                    label: s.name,
                                }))}
                                value={d.staff_ids}
                                onChange={(v) => form.setData('staff_ids', v)}
                            />
                        </Field>
                    )}
                    <CheckRow
                        id="t-active"
                        checked={d.is_active}
                        onChange={(v) => form.setData('is_active', v)}
                        label="Vklopljen"
                    />

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={onClose}>
                            Prekliči
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            Shrani
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

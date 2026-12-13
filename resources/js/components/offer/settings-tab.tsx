import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import ResourceTypeController from '@/actions/App/Http/Controllers/Company/ResourceTypeController';
import {
    CheckRow,
    Field,
    numberOrNull,
    selectClass,
} from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { firstError } from '@/lib/format';
import { OFFER_ICONS } from '@/lib/offer-icons';
import { cn } from '@/lib/utils';
import type {
    BookingMode,
    OfferEditProps,
    ResourceSelection,
} from '@/types/offer';
import { t } from '@/lib/i18n';

/** Nastavitve ponudbe: osnovno, pravila rezervacij in nastavitve načina. */
export default function SettingsTab({
    type,
    modes,
    selections,
    can,
}: OfferEditProps) {
    const form = useForm({
        name: type.name,
        slug: type.slug,
        description: type.description ?? '',
        icon: type.icon,
        color: type.color ?? '#3b5bdb',
        booking_mode: type.booking_mode,
        resource_label: type.resource_label ?? '',
        resource_selection: type.resource_selection,
        allow_guests: type.allow_guests,
        requires_approval: type.requires_approval,
        min_advance_minutes: type.min_advance_minutes,
        max_advance_days: type.max_advance_days,
        cancellation_hours: type.cancellation_hours,
        slot_interval_minutes: type.slot_interval_minutes,
        min_duration_minutes: type.min_duration_minutes,
        max_duration_minutes: type.max_duration_minutes,
        nightly_unit: type.nightly_unit,
        check_in_time: type.check_in_time ?? '',
        check_out_time: type.check_out_time ?? '',
        min_units: type.min_units,
        max_units: type.max_units,
        max_quantity_per_booking: type.max_quantity_per_booking,
        is_active: type.is_active,
    });
    const d = form.data;
    const e = form.errors;
    const mode = d.booking_mode;
    const readOnly = !can.edit;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            check_in_time: data.check_in_time || null,
            check_out_time: data.check_out_time || null,
        }));
        form.put(ResourceTypeController.update(type.slug).url, {
            preserveScroll: true,
        });
    };

    const destroy = () => {
        if (confirm(t('Izbrišem ponudbo? Pretekle rezervacije ostanejo.'))) {
            router.delete(ResourceTypeController.destroy(type.slug).url, {
                onError: (errors) => toast.error(firstError(errors)),
            });
        }
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-6">
            <fieldset disabled={readOnly} className="flex flex-col gap-6">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            {t('Osnovno')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2">
                        <Field label={t('Ime')} htmlFor="name" error={e.name}>
                            <Input
                                id="name"
                                value={d.name}
                                onChange={(ev) =>
                                    form.setData('name', ev.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label={t('Spletni naslov')}
                            htmlFor="slug"
                            error={e.slug}
                            hint={t('Del naslova strani za rezervacijo.')}
                        >
                            <Input
                                id="slug"
                                value={d.slug}
                                onChange={(ev) =>
                                    form.setData('slug', ev.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label={t('Opis')}
                            htmlFor="description"
                            error={e.description}
                            className="md:col-span-2"
                        >
                            <Textarea
                                id="description"
                                rows={3}
                                value={d.description}
                                onChange={(ev) =>
                                    form.setData('description', ev.target.value)
                                }
                            />
                        </Field>
                        <Field label={t('Ikona')} className="md:col-span-2">
                            <div className="flex flex-wrap gap-1.5">
                                {Object.entries(OFFER_ICONS).map(
                                    ([name, Icon]) => (
                                        <button
                                            key={name}
                                            type="button"
                                            title={name}
                                            onClick={() =>
                                                form.setData('icon', name)
                                            }
                                            className={cn(
                                                'flex size-9 items-center justify-center rounded-md border',
                                                d.icon === name
                                                    ? 'border-primary bg-primary/10 text-primary'
                                                    : 'hover:bg-accent',
                                            )}
                                        >
                                            <Icon className="size-4" />
                                        </button>
                                    ),
                                )}
                            </div>
                        </Field>
                        <Field label={t('Barva')} error={e.color}>
                            <div className="flex items-center gap-2">
                                <input
                                    type="color"
                                    value={d.color}
                                    onChange={(ev) =>
                                        form.setData('color', ev.target.value)
                                    }
                                    className="h-9 w-14 cursor-pointer rounded border"
                                />
                                <Input
                                    value={d.color}
                                    onChange={(ev) =>
                                        form.setData('color', ev.target.value)
                                    }
                                    className="w-32 font-mono"
                                />
                            </div>
                        </Field>
                        <Field
                            label={t('Ime vira (ednina)')}
                            htmlFor="resource_label"
                            error={e.resource_label}
                            hint={t(
                                'Npr. Konj, Frizer, Avto, Hiška, Soba, Igrišče.',
                            )}
                        >
                            <Input
                                id="resource_label"
                                value={d.resource_label}
                                onChange={(ev) =>
                                    form.setData(
                                        'resource_label',
                                        ev.target.value,
                                    )
                                }
                            />
                        </Field>
                        <div className="md:col-span-2">
                            <CheckRow
                                id="is_active"
                                checked={d.is_active}
                                onChange={(v) => form.setData('is_active', v)}
                                label={t('Vklopljeno')}
                                description={t(
                                    'Izklopljena ponudba ni vidna strankam; osebje lahko še vedno vnaša rezervacije.',
                                )}
                            />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            {t('Pravila rezervacij')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2">
                        <Field
                            label={t('Način rezervacije')}
                            htmlFor="booking_mode"
                            error={e.booking_mode}
                        >
                            <select
                                id="booking_mode"
                                className={selectClass}
                                value={d.booking_mode}
                                onChange={(ev) =>
                                    form.setData(
                                        'booking_mode',
                                        ev.target.value as BookingMode,
                                    )
                                }
                            >
                                {modes.map((m) => (
                                    <option key={m.value} value={m.value}>
                                        {m.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            label={t('Kdo izbere vir')}
                            htmlFor="resource_selection"
                            error={e.resource_selection}
                        >
                            <select
                                id="resource_selection"
                                className={selectClass}
                                value={d.resource_selection}
                                onChange={(ev) =>
                                    form.setData(
                                        'resource_selection',
                                        ev.target.value as ResourceSelection,
                                    )
                                }
                            >
                                {selections.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <CheckRow
                            id="allow_guests"
                            checked={d.allow_guests}
                            onChange={(v) => form.setData('allow_guests', v)}
                            label={t('Rezervirajo lahko tudi gostje')}
                            description={t(
                                'Brez računa, z imenom, e-naslovom in telefonom.',
                            )}
                        />
                        <CheckRow
                            id="requires_approval"
                            checked={d.requires_approval}
                            onChange={(v) =>
                                form.setData('requires_approval', v)
                            }
                            label={t('Zahteva potrditev')}
                            description={t(
                                'Rezervacije strank čakajo na potrditev osebja.',
                            )}
                        />
                        <Field
                            label={t('Najmanj vnaprej (minute)')}
                            htmlFor="min_advance_minutes"
                            error={e.min_advance_minutes}
                            hint={t(
                                'Koliko pred začetkom je rezervacija še mogoča.',
                            )}
                        >
                            <Input
                                id="min_advance_minutes"
                                type="number"
                                min={0}
                                value={d.min_advance_minutes}
                                onChange={(ev) =>
                                    form.setData(
                                        'min_advance_minutes',
                                        Number(ev.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t('Največ vnaprej (dni)')}
                            htmlFor="max_advance_days"
                            error={e.max_advance_days}
                        >
                            <Input
                                id="max_advance_days"
                                type="number"
                                min={0}
                                value={d.max_advance_days}
                                onChange={(ev) =>
                                    form.setData(
                                        'max_advance_days',
                                        Number(ev.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t(
                                'Brezplačna odpoved do (ur pred začetkom)',
                            )}
                            htmlFor="cancellation_hours"
                            error={e.cancellation_hours}
                            hint={t(
                                'Prazno = stranka lahko odpove kadarkoli pred začetkom.',
                            )}
                        >
                            <Input
                                id="cancellation_hours"
                                type="number"
                                min={0}
                                value={d.cancellation_hours ?? ''}
                                onChange={(ev) =>
                                    form.setData(
                                        'cancellation_hours',
                                        numberOrNull(ev.target.value),
                                    )
                                }
                            />
                        </Field>
                        {(mode === 'timeslot' || mode === 'hourly') && (
                            <Field
                                label={t('Največ mest na rezervacijo')}
                                htmlFor="max_quantity_per_booking"
                                error={e.max_quantity_per_booking}
                            >
                                <Input
                                    id="max_quantity_per_booking"
                                    type="number"
                                    min={1}
                                    value={d.max_quantity_per_booking}
                                    onChange={(ev) =>
                                        form.setData(
                                            'max_quantity_per_booking',
                                            Number(ev.target.value),
                                        )
                                    }
                                />
                            </Field>
                        )}
                    </CardContent>
                </Card>

                {(mode === 'service' || mode === 'hourly') && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {mode === 'service'
                                    ? t('Storitve')
                                    : t('Urni najem')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 md:grid-cols-3">
                            <Field
                                label={t('Korak začetkov (minute)')}
                                htmlFor="slot_interval_minutes"
                                error={e.slot_interval_minutes}
                                hint={t('Npr. 15 → 9:00, 9:15, 9:30 …')}
                            >
                                <Input
                                    id="slot_interval_minutes"
                                    type="number"
                                    min={5}
                                    step={5}
                                    value={d.slot_interval_minutes}
                                    onChange={(ev) =>
                                        form.setData(
                                            'slot_interval_minutes',
                                            Number(ev.target.value),
                                        )
                                    }
                                />
                            </Field>
                            {mode === 'hourly' && (
                                <>
                                    <Field
                                        label={t('Najkrajše trajanje (minute)')}
                                        htmlFor="min_duration_minutes"
                                        error={e.min_duration_minutes}
                                    >
                                        <Input
                                            id="min_duration_minutes"
                                            type="number"
                                            min={5}
                                            value={d.min_duration_minutes ?? ''}
                                            onChange={(ev) =>
                                                form.setData(
                                                    'min_duration_minutes',
                                                    numberOrNull(
                                                        ev.target.value,
                                                    ),
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label={t('Najdaljše trajanje (minute)')}
                                        htmlFor="max_duration_minutes"
                                        error={e.max_duration_minutes}
                                    >
                                        <Input
                                            id="max_duration_minutes"
                                            type="number"
                                            min={5}
                                            value={d.max_duration_minutes ?? ''}
                                            onChange={(ev) =>
                                                form.setData(
                                                    'max_duration_minutes',
                                                    numberOrNull(
                                                        ev.target.value,
                                                    ),
                                                )
                                            }
                                        />
                                    </Field>
                                </>
                            )}
                        </CardContent>
                    </Card>
                )}

                {mode === 'nightly' && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {t('Dnevi / nočitve')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 md:grid-cols-3">
                            <Field
                                label={t('Obračun po')}
                                htmlFor="nightly_unit"
                                error={e.nightly_unit}
                            >
                                <select
                                    id="nightly_unit"
                                    className={selectClass}
                                    value={d.nightly_unit}
                                    onChange={(ev) =>
                                        form.setData(
                                            'nightly_unit',
                                            ev.target.value as 'night' | 'day',
                                        )
                                    }
                                >
                                    <option value="night">
                                        {t('nočeh (nastanitve)')}
                                    </option>
                                    <option value="day">
                                        {t('dneh (najem)')}
                                    </option>
                                </select>
                            </Field>
                            <Field
                                label={
                                    d.nightly_unit === 'night'
                                        ? t('Prihod od')
                                        : t('Prevzem ob')
                                }
                                htmlFor="check_in_time"
                                error={e.check_in_time}
                                hint={t('Privzeto :default_check_in.', {
                                    default_check_in: type.default_check_in,
                                })}
                            >
                                <Input
                                    id="check_in_time"
                                    type="time"
                                    value={d.check_in_time}
                                    onChange={(ev) =>
                                        form.setData(
                                            'check_in_time',
                                            ev.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label={
                                    d.nightly_unit === 'night'
                                        ? t('Odhod do')
                                        : t('Vračilo ob')
                                }
                                htmlFor="check_out_time"
                                error={e.check_out_time}
                                hint={t('Privzeto :default_check_out.', {
                                    default_check_out: type.default_check_out,
                                })}
                            >
                                <Input
                                    id="check_out_time"
                                    type="time"
                                    value={d.check_out_time}
                                    onChange={(ev) =>
                                        form.setData(
                                            'check_out_time',
                                            ev.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label={
                                    d.nightly_unit === 'night'
                                        ? t('Najmanj noči')
                                        : t('Najmanj dni')
                                }
                                htmlFor="min_units"
                                error={e.min_units}
                            >
                                <Input
                                    id="min_units"
                                    type="number"
                                    min={1}
                                    value={d.min_units}
                                    onChange={(ev) =>
                                        form.setData(
                                            'min_units',
                                            Number(ev.target.value),
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label={
                                    d.nightly_unit === 'night'
                                        ? t('Največ noči')
                                        : t('Največ dni')
                                }
                                htmlFor="max_units"
                                error={e.max_units}
                            >
                                <Input
                                    id="max_units"
                                    type="number"
                                    min={1}
                                    value={d.max_units ?? ''}
                                    onChange={(ev) =>
                                        form.setData(
                                            'max_units',
                                            numberOrNull(ev.target.value),
                                        )
                                    }
                                />
                            </Field>
                        </CardContent>
                    </Card>
                )}
            </fieldset>

            {(can.edit || can.delete) && (
                <div className="flex items-center justify-between">
                    {can.edit ? (
                        <Button type="submit" disabled={form.processing}>
                            {t('Shrani')}
                        </Button>
                    ) : (
                        <span />
                    )}
                    {can.delete && (
                        <Button
                            type="button"
                            variant="ghost"
                            className="text-destructive"
                            onClick={destroy}
                        >
                            {t('Izbriši ponudbo')}
                        </Button>
                    )}
                </div>
            )}
        </form>
    );
}

import { Head, useForm } from '@inertiajs/react';
import { Wand2 } from 'lucide-react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { CheckRow, Field } from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { MODE_ICONS } from '@/lib/offer-icons';
import { cn } from '@/lib/utils';
import {
    create as offerCreate,
    index as offerIndex,
    store as offerStore,
} from '@/routes/company/resource-types';
import type { BookingMode, ModeOption } from '@/types/offer';

type Preset = { value: string; label: string; mode: BookingMode };

/** Nova ponudba: iz predloge (z vzorčnimi podatki) ali prazna z izbranim načinom. */
export default function OfferCreate({
    presets,
    modes,
}: {
    presets: Preset[];
    modes: ModeOption[];
}) {
    const form = useForm({
        preset: '',
        with_samples: true,
        name: '',
        booking_mode: '' as BookingMode | '',
    });

    const choosePreset = (preset: Preset) =>
        form.setData({
            ...form.data,
            preset: preset.value,
            booking_mode: '',
            name: form.data.name || preset.label.replace(/\s*\(.*\)$/, ''),
        });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(offerStore().url);
    };

    return (
        <>
            <Head title="Nova ponudba" />

            <form onSubmit={submit} className="flex flex-col gap-8 p-4">
                <Heading
                    title="Nova ponudba"
                    description="Začnite s predlogo ali izberite način rezervacije. Vse lahko kasneje spremenite."
                />

                <section>
                    <h3 className="mb-3 flex items-center gap-2 font-medium">
                        <Wand2 className="size-4" />
                        Predloge
                    </h3>
                    <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        {presets.map((preset) => {
                            const Icon = MODE_ICONS[preset.mode];

                            return (
                                <button
                                    key={preset.value}
                                    type="button"
                                    onClick={() => choosePreset(preset)}
                                    className={cn(
                                        'flex items-center gap-3 rounded-lg border bg-card p-3 text-left text-sm transition',
                                        form.data.preset === preset.value
                                            ? 'border-primary ring-2 ring-primary/30'
                                            : 'hover:border-primary/50',
                                    )}
                                >
                                    <Icon className="size-4 shrink-0 text-muted-foreground" />
                                    {preset.label}
                                </button>
                            );
                        })}
                    </div>
                </section>

                <section>
                    <h3 className="mb-3 font-medium">
                        … ali prazna ponudba z izbranim načinom rezervacije
                    </h3>
                    <div className="grid gap-2 sm:grid-cols-2">
                        {modes.map((mode) => {
                            const Icon = MODE_ICONS[mode.value];

                            return (
                                <button
                                    key={mode.value}
                                    type="button"
                                    onClick={() =>
                                        form.setData({
                                            ...form.data,
                                            booking_mode: mode.value,
                                            preset: '',
                                        })
                                    }
                                    className={cn(
                                        'flex items-start gap-3 rounded-lg border bg-card p-3 text-left transition',
                                        form.data.booking_mode === mode.value
                                            ? 'border-primary ring-2 ring-primary/30'
                                            : 'hover:border-primary/50',
                                    )}
                                >
                                    <Icon className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                    <span>
                                        <span className="block text-sm font-medium">
                                            {mode.label}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">
                                            {mode.example}
                                        </span>
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                    {form.errors.booking_mode && (
                        <p className="mt-2 text-sm text-destructive">
                            {form.errors.booking_mode}
                        </p>
                    )}
                </section>

                <div className="grid max-w-xl gap-4">
                    <Field
                        label="Ime"
                        htmlFor="name"
                        error={form.errors.name}
                        hint="Prikazano strankam, npr. »Frizerski salon« ali »Sobe«."
                    >
                        <Input
                            id="name"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                    </Field>
                    {form.data.preset && (
                        <CheckRow
                            id="with_samples"
                            checked={form.data.with_samples}
                            onChange={(value) =>
                                form.setData('with_samples', value)
                            }
                            label="Dodaj vzorčne podatke"
                            description="Vzorčni viri, storitve, termini in delovni čas, ki jih lahko uredite."
                        />
                    )}
                    <div>
                        <Button
                            type="submit"
                            disabled={
                                form.processing ||
                                (!form.data.preset && !form.data.booking_mode)
                            }
                        >
                            Ustvari
                        </Button>
                    </div>
                </div>
            </form>
        </>
    );
}

OfferCreate.layout = {
    breadcrumbs: [
        { title: 'Ponudba', href: offerIndex() },
        { title: 'Nova ponudba', href: offerCreate() },
    ],
};

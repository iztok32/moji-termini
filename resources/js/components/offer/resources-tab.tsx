import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import ResourceController from '@/actions/App/Http/Controllers/Company/ResourceController';
import {
    CheckRow,
    Field,
    formatPrice,
    numberOrNull,
    selectClass,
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
import { firstError } from '@/lib/format';
import type { OfferEditProps, OfferResource, Property } from '@/types/offer';

/** Viri ponudbe (frizer, konj, soba, igrišče …). */
export default function ResourcesTab(props: OfferEditProps) {
    const { type, resources, staff, can } = props;
    const [editing, setEditing] = useState<OfferResource | 'new' | null>(null);
    const priced =
        type.booking_mode === 'nightly' || type.booking_mode === 'hourly';
    const staffName = (id: number | null) =>
        staff.find((s) => s.id === id)?.name;

    const destroy = (resource: OfferResource) => {
        if (confirm(`Izbrišem ${resource.name}?`)) {
            router.delete(ResourceController.destroy(resource.id).url, {
                preserveScroll: true,
                onError: (errors) => toast.error(firstError(errors)),
            });
        }
    };

    return (
        <div className="flex flex-col gap-4">
            <div className="flex items-center justify-between gap-4">
                <p className="text-sm text-muted-foreground">
                    Kaj stranke rezervirajo
                    {type.resource_label
                        ? ` (${type.resource_label.toLowerCase()})`
                        : ''}
                    . Kapaciteta pove, koliko rezervacij vir sprejme hkrati.
                </p>
                {can.edit && (
                    <Button size="sm" onClick={() => setEditing('new')}>
                        <Plus />
                        Dodaj vir
                    </Button>
                )}
            </div>

            {resources.length === 0 ? (
                <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                    Ni še virov.
                    {type.booking_mode === 'timeslot' &&
                        ' Termini delujejo tudi brez virov (npr. skupinska vadba).'}
                </div>
            ) : (
                <div className="divide-y rounded-xl border">
                    {resources.map((resource) => (
                        <div
                            key={resource.id}
                            className="flex items-start gap-3 p-3"
                        >
                            <span
                                className="mt-1.5 size-3 shrink-0 rounded-full border"
                                style={{
                                    background: resource.color ?? undefined,
                                }}
                            />
                            <div className="min-w-0 flex-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-medium">
                                        {resource.name}
                                    </span>
                                    {!resource.is_active && (
                                        <Badge variant="secondary">
                                            Izklopljen
                                        </Badge>
                                    )}
                                </div>
                                <p className="flex flex-wrap gap-x-4 text-xs text-muted-foreground">
                                    {resource.capacity > 1 && (
                                        <span>
                                            Kapaciteta: {resource.capacity}
                                        </span>
                                    )}
                                    {resource.max_guests && (
                                        <span>
                                            Največ oseb: {resource.max_guests}
                                        </span>
                                    )}
                                    {priced && (
                                        <span>
                                            Cena: {formatPrice(resource.price)}
                                        </span>
                                    )}
                                    {resource.user_id && (
                                        <span>
                                            Zaposleni:{' '}
                                            {staffName(resource.user_id)}
                                        </span>
                                    )}
                                    {resource.properties.map((p) => (
                                        <span key={p.label}>
                                            {p.label}: {p.value}
                                        </span>
                                    ))}
                                </p>
                            </div>
                            {can.edit && (
                                <div className="flex gap-1">
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        aria-label="Uredi"
                                        onClick={() => setEditing(resource)}
                                    >
                                        <Pencil />
                                    </Button>
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        aria-label="Izbriši"
                                        onClick={() => destroy(resource)}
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
                <ResourceDialog
                    {...props}
                    resource={editing === 'new' ? null : editing}
                    onClose={() => setEditing(null)}
                />
            )}
        </div>
    );
}

function ResourceDialog({
    type,
    staff,
    resource,
    onClose,
}: OfferEditProps & { resource: OfferResource | null; onClose: () => void }) {
    const form = useForm({
        name: resource?.name ?? '',
        description: resource?.description ?? '',
        color: resource?.color ?? '',
        capacity: resource?.capacity ?? 1,
        max_guests: resource?.max_guests ?? null,
        price: resource?.price ?? null,
        user_id: resource?.user_id ?? null,
        properties: resource?.properties ?? ([] as Property[]),
        is_active: resource?.is_active ?? true,
    });
    const d = form.data;
    const e = form.errors as Record<string, string | undefined>;
    const mode = type.booking_mode;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, color: data.color || null }));
        const options = { preserveScroll: true, onSuccess: onClose };

        if (resource) {
            form.put(ResourceController.update(resource.id).url, options);
        } else {
            form.post(ResourceController.store(type.slug).url, options);
        }
    };

    const setProperty = (index: number, patch: Partial<Property>) =>
        form.setData(
            'properties',
            d.properties.map((p, i) => (i === index ? { ...p, ...patch } : p)),
        );

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {resource ? resource.name : 'Nov vir'}
                        </DialogTitle>
                    </DialogHeader>

                    <Field label="Ime" htmlFor="r-name" error={e.name}>
                        <Input
                            id="r-name"
                            value={d.name}
                            onChange={(ev) =>
                                form.setData('name', ev.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Opis"
                        htmlFor="r-description"
                        error={e.description}
                    >
                        <Textarea
                            id="r-description"
                            rows={2}
                            value={d.description}
                            onChange={(ev) =>
                                form.setData('description', ev.target.value)
                            }
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Kapaciteta"
                            htmlFor="r-capacity"
                            error={e.capacity}
                            hint="Hkratne rezervacije (običajno 1)."
                        >
                            <Input
                                id="r-capacity"
                                type="number"
                                min={1}
                                value={d.capacity}
                                onChange={(ev) =>
                                    form.setData(
                                        'capacity',
                                        Number(ev.target.value),
                                    )
                                }
                            />
                        </Field>
                        {mode === 'nightly' && (
                            <Field
                                label="Največ oseb"
                                htmlFor="r-max_guests"
                                error={e.max_guests}
                            >
                                <Input
                                    id="r-max_guests"
                                    type="number"
                                    min={1}
                                    value={d.max_guests ?? ''}
                                    onChange={(ev) =>
                                        form.setData(
                                            'max_guests',
                                            numberOrNull(ev.target.value),
                                        )
                                    }
                                />
                            </Field>
                        )}
                        {(mode === 'nightly' || mode === 'hourly') && (
                            <Field
                                label={
                                    mode === 'hourly'
                                        ? 'Cena na uro (€)'
                                        : type.nightly_unit === 'day'
                                          ? 'Cena na dan (€)'
                                          : 'Cena na noč (€)'
                                }
                                htmlFor="r-price"
                                error={e.price}
                            >
                                <Input
                                    id="r-price"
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
                        )}
                        <Field
                            label="Zaposleni"
                            htmlFor="r-user"
                            error={e.user_id}
                            hint="Če je vir oseba (npr. frizer)."
                        >
                            <select
                                id="r-user"
                                className={selectClass}
                                value={d.user_id ?? ''}
                                onChange={(ev) =>
                                    form.setData(
                                        'user_id',
                                        numberOrNull(ev.target.value),
                                    )
                                }
                            >
                                <option value="">—</option>
                                {staff.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {s.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Barva" error={e.color}>
                            <div className="flex items-center gap-2">
                                <input
                                    type="color"
                                    value={d.color || '#3b5bdb'}
                                    onChange={(ev) =>
                                        form.setData('color', ev.target.value)
                                    }
                                    className="h-9 w-14 cursor-pointer rounded border"
                                />
                                {d.color && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            form.setData('color', '')
                                        }
                                    >
                                        Brez
                                    </Button>
                                )}
                            </div>
                        </Field>
                    </div>

                    <Field
                        label="Lastnosti"
                        hint="Prikazane strankam, npr. Letnik: 2015."
                    >
                        <div className="grid gap-2">
                            {d.properties.map((property, index) => (
                                <div key={index} className="flex gap-2">
                                    <Input
                                        placeholder="Lastnost"
                                        value={property.label}
                                        onChange={(ev) =>
                                            setProperty(index, {
                                                label: ev.target.value,
                                            })
                                        }
                                    />
                                    <Input
                                        placeholder="Vrednost"
                                        value={property.value}
                                        onChange={(ev) =>
                                            setProperty(index, {
                                                value: ev.target.value,
                                            })
                                        }
                                    />
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        aria-label="Odstrani"
                                        onClick={() =>
                                            form.setData(
                                                'properties',
                                                d.properties.filter(
                                                    (_, i) => i !== index,
                                                ),
                                            )
                                        }
                                    >
                                        <X />
                                    </Button>
                                </div>
                            ))}
                            <div>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        form.setData('properties', [
                                            ...d.properties,
                                            { label: '', value: '' },
                                        ])
                                    }
                                >
                                    <Plus />
                                    Dodaj lastnost
                                </Button>
                            </div>
                            {Object.entries(e)
                                .filter(([key]) =>
                                    key.startsWith('properties.'),
                                )
                                .slice(0, 1)
                                .map(([key]) => (
                                    <p
                                        key={key}
                                        className="text-sm text-destructive"
                                    >
                                        Lastnost in vrednost sta obvezni.
                                    </p>
                                ))}
                        </div>
                    </Field>

                    <CheckRow
                        id="r-active"
                        checked={d.is_active}
                        onChange={(v) => form.setData('is_active', v)}
                        label="Vklopljen"
                        description="Izklopljen vir ni na voljo za nove rezervacije."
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

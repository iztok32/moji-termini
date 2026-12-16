import { router, useForm } from '@inertiajs/react';
import { Images, Pencil, Plus, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import ResourceController from '@/actions/App/Http/Controllers/Company/ResourceController';
import AmenitiesField from '@/components/offer/amenities-field';
import {
    CheckRow,
    Field,
    formatPrice,
    numberOrNull,
    selectClass,
} from '@/components/offer/form';
import ResourcePhotos from '@/components/offer/resource-photos';
import RichTextEditor from '@/components/rich-text-editor';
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
import { firstError } from '@/lib/format';
import type { OfferEditProps, OfferResource, Property } from '@/types/offer';
import { plural } from '@/lib/dates';
import { t } from '@/lib/i18n';

/** Viri ponudbe (frizer, konj, soba, igrišče …). */
export default function ResourcesTab(props: OfferEditProps) {
    const { type, resources, staff, can } = props;
    // Id urejanega vira; podatke vedno beremo iz props, da so fotografije sveže
    const [editing, setEditing] = useState<number | 'new' | null>(null);
    const editedResource =
        typeof editing === 'number'
            ? resources.find((r) => r.id === editing)
            : null;
    const priced =
        type.booking_mode === 'nightly' || type.booking_mode === 'hourly';
    const staffName = (id: number | null) =>
        staff.find((s) => s.id === id)?.name;

    const destroy = (resource: OfferResource) => {
        if (confirm(t('Izbrišem :name?', { name: resource.name }))) {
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
                    {type.resource_label
                        ? t(
                              'Kaj stranke rezervirajo (:resources). Kapaciteta pove, koliko rezervacij vir sprejme hkrati.',
                              { resources: type.resource_label.toLowerCase() },
                          )
                        : t(
                              'Kaj stranke rezervirajo. Kapaciteta pove, koliko rezervacij vir sprejme hkrati.',
                          )}
                </p>
                {can.edit && (
                    <Button size="sm" onClick={() => setEditing('new')}>
                        <Plus />
                        {t('Dodaj vir')}
                    </Button>
                )}
            </div>

            {resources.length === 0 ? (
                <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                    {t('Ni še virov.')}
                    {type.booking_mode === 'timeslot' &&
                        t(
                            ' Termini delujejo tudi brez virov (npr. skupinska vadba).',
                        )}
                </div>
            ) : (
                <div className="divide-y rounded-xl border">
                    {resources.map((resource) => (
                        <div
                            key={resource.id}
                            className="flex items-start gap-3 p-3"
                        >
                            {resource.photos.length > 0 ? (
                                <img
                                    src={resource.photos[0].thumb_url}
                                    alt=""
                                    className="size-12 shrink-0 rounded-md border object-cover"
                                    loading="lazy"
                                />
                            ) : (
                                <span
                                    className="mt-1.5 size-3 shrink-0 rounded-full border"
                                    style={{
                                        background: resource.color ?? undefined,
                                    }}
                                />
                            )}
                            <div className="min-w-0 flex-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    {resource.photos.length > 0 &&
                                        resource.color && (
                                            <span
                                                className="size-2.5 shrink-0 rounded-full"
                                                style={{
                                                    background: resource.color,
                                                }}
                                            />
                                        )}
                                    <span className="font-medium">
                                        {resource.name}
                                    </span>
                                    {!resource.is_active && (
                                        <Badge variant="secondary">
                                            {t('Izklopljen')}
                                        </Badge>
                                    )}
                                    {resource.photos.length > 0 && (
                                        <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                                            <Images className="size-3" />
                                            {resource.photos.length}
                                        </span>
                                    )}
                                </div>
                                <p className="flex flex-wrap gap-x-4 text-xs text-muted-foreground">
                                    {resource.capacity > 1 && (
                                        <span>
                                            {t('Kapaciteta:')}{' '}
                                            {resource.capacity}
                                        </span>
                                    )}
                                    {resource.max_guests && (
                                        <span>
                                            {t('Največ oseb:')}{' '}
                                            {resource.max_guests}
                                        </span>
                                    )}
                                    {priced && (
                                        <span>
                                            {t('Cena:')}{' '}
                                            {formatPrice(resource.price)}
                                        </span>
                                    )}
                                    {resource.user_id && (
                                        <span>
                                            {t('Zaposleni:')}{' '}
                                            {staffName(resource.user_id)}
                                        </span>
                                    )}
                                    {resource.properties.map((p) => (
                                        <span key={p.label}>
                                            {p.label}: {p.value}
                                        </span>
                                    ))}
                                    {resource.amenities.length > 0 && (
                                        <span>
                                            {plural(
                                                resource.amenities.length,
                                                'kos opreme|kosa opreme|kosi opreme|kosov opreme',
                                            )}
                                        </span>
                                    )}
                                </p>
                            </div>
                            {can.edit && (
                                <div className="flex gap-1">
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        aria-label={t('Uredi')}
                                        onClick={() => setEditing(resource.id)}
                                    >
                                        <Pencil />
                                    </Button>
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        aria-label={t('Izbriši')}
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

            {(editing === 'new' || editedResource) && (
                <ResourceDialog
                    key={editing ?? 'none'}
                    {...props}
                    resource={editedResource ?? null}
                    onClose={() => setEditing(null)}
                    onCreated={setEditing}
                />
            )}
        </div>
    );
}

function ResourceDialog({
    type,
    staff,
    resources,
    amenity_options,
    resource,
    onClose,
    onCreated,
}: OfferEditProps & {
    resource: OfferResource | null;
    onClose: () => void;
    /** Po dodajanju ostane okno odprto za nov vir, da lahko dodamo fotografije. */
    onCreated: (id: number) => void;
}) {
    const form = useForm({
        name: resource?.name ?? '',
        description: resource?.description ?? '',
        color: resource?.color ?? '',
        capacity: resource?.capacity ?? 1,
        max_guests: resource?.max_guests ?? null,
        price: resource?.price ?? null,
        user_id: resource?.user_id ?? null,
        properties: resource?.properties ?? ([] as Property[]),
        amenities: resource?.amenities ?? ([] as string[]),
        is_active: resource?.is_active ?? true,
    });
    const d = form.data;
    const e = form.errors as Record<string, string | undefined>;
    const mode = type.booking_mode;
    const [uploading, setUploading] = useState(false);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, color: data.color || null }));

        if (resource) {
            form.put(ResourceController.update(resource.id).url, {
                preserveScroll: true,
                onSuccess: onClose,
            });
        } else {
            const before = new Set(resources.map((r) => r.id));
            form.post(ResourceController.store(type.slug).url, {
                preserveScroll: true,
                onSuccess: (page) => {
                    const created = (
                        page.props.resources as OfferResource[]
                    ).find((r) => !before.has(r.id));

                    if (created) {
                        onCreated(created.id);
                    } else {
                        onClose();
                    }
                },
            });
        }
    };

    const setProperty = (index: number, patch: Partial<Property>) =>
        form.setData(
            'properties',
            d.properties.map((p, i) => (i === index ? { ...p, ...patch } : p)),
        );

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {resource ? resource.name : t('Nov vir')}
                        </DialogTitle>
                    </DialogHeader>

                    <Field label={t('Ime')} htmlFor="r-name" error={e.name}>
                        <Input
                            id="r-name"
                            value={d.name}
                            onChange={(ev) =>
                                form.setData('name', ev.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label={t('Opis')}
                        htmlFor="r-description"
                        error={e.description}
                        hint={t(
                            'Prikazan strankam pri rezervaciji. Uporabite naslove, sezname in poudarke.',
                        )}
                    >
                        <RichTextEditor
                            id="r-description"
                            value={d.description}
                            invalid={!!e.description}
                            onChange={(html) =>
                                form.setData('description', html)
                            }
                        />
                    </Field>

                    <Field
                        label={t('Fotografije')}
                        hint={
                            resource
                                ? t(
                                      'Prva fotografija je naslovna. Spremembe se shranijo takoj.',
                                  )
                                : undefined
                        }
                    >
                        {resource ? (
                            <ResourcePhotos
                                resourceId={resource.id}
                                photos={resource.photos}
                                onUploadingChange={setUploading}
                            />
                        ) : (
                            <p className="rounded-md border border-dashed p-3 text-sm text-muted-foreground">
                                {t(
                                    'Fotografije dodate, ko vir shranite; okno ostane odprto.',
                                )}
                            </p>
                        )}
                    </Field>

                    <Field
                        label={t('Oprema')}
                        error={
                            e.amenities ??
                            Object.entries(e).find(([k]) =>
                                k.startsWith('amenities.'),
                            )?.[1]
                        }
                    >
                        <AmenitiesField
                            options={amenity_options}
                            value={d.amenities}
                            onChange={(v) => form.setData('amenities', v)}
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label={t('Kapaciteta')}
                            htmlFor="r-capacity"
                            error={e.capacity}
                            hint={t('Hkratne rezervacije (običajno 1).')}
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
                                label={t('Največ oseb')}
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
                                        ? t('Cena na uro (€)')
                                        : type.nightly_unit === 'day'
                                          ? t('Cena na dan (€)')
                                          : t('Cena na noč (€)')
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
                            label={t('Zaposleni')}
                            htmlFor="r-user"
                            error={e.user_id}
                            hint={t('Če je vir oseba (npr. frizer).')}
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
                        <Field label={t('Barva')} error={e.color}>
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
                                        {t('Brez')}
                                    </Button>
                                )}
                            </div>
                        </Field>
                    </div>

                    <Field
                        label={t('Lastnosti')}
                        hint={t('Prikazane strankam, npr. Letnik: 2015.')}
                    >
                        <div className="grid gap-2">
                            {d.properties.map((property, index) => (
                                <div key={index} className="flex gap-2">
                                    <Input
                                        placeholder={t('Lastnost')}
                                        value={property.label}
                                        onChange={(ev) =>
                                            setProperty(index, {
                                                label: ev.target.value,
                                            })
                                        }
                                    />
                                    <Input
                                        placeholder={t('Vrednost')}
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
                                        aria-label={t('Odstrani')}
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
                                    {t('Dodaj lastnost')}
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
                                        {t('Lastnost in vrednost sta obvezni.')}
                                    </p>
                                ))}
                        </div>
                    </Field>

                    <CheckRow
                        id="r-active"
                        checked={d.is_active}
                        onChange={(v) => form.setData('is_active', v)}
                        label={t('Vklopljen')}
                        description={t(
                            'Izklopljen vir ni na voljo za nove rezervacije.',
                        )}
                    />

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={onClose}>
                            {t('Prekliči')}
                        </Button>
                        <Button
                            type="submit"
                            disabled={form.processing || uploading}
                        >
                            {t('Shrani')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

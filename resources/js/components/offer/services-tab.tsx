import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import ServiceController from '@/actions/App/Http/Controllers/Company/ServiceController';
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
import type { OfferEditProps, OfferService } from '@/types/offer';
import { t } from '@/lib/i18n';

/** Storitve s trajanjem (frizer: striženje 30 min, barvanje 90 min …). */
export default function ServicesTab(props: OfferEditProps) {
    const { type, services, resources, can } = props;
    const [editing, setEditing] = useState<OfferService | 'new' | null>(null);
    const resourceNames = (ids: number[]) =>
        ids.length === 0
            ? t('vsi (:resources)', {
                  resources: type.resource_label_display.toLowerCase(),
              })
            : resources
                  .filter((r) => ids.includes(r.id))
                  .map((r) => r.name)
                  .join(', ');

    const destroy = (service: OfferService) => {
        if (confirm(t('Izbrišem storitev :name?', { name: service.name }))) {
            router.delete(ServiceController.destroy(service.id).url, {
                preserveScroll: true,
            });
        }
    };

    return (
        <div className="flex flex-col gap-4">
            <div className="flex items-center justify-between gap-4">
                <p className="text-sm text-muted-foreground">
                    {t(
                        'Stranka izbere storitev, sistem pa ponudi proste začetke glede na delovni čas in obstoječe rezervacije.',
                    )}
                </p>
                {can.edit && (
                    <Button size="sm" onClick={() => setEditing('new')}>
                        <Plus />
                        {t('Dodaj storitev')}
                    </Button>
                )}
            </div>

            {services.length === 0 ? (
                <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                    {t('Ni še storitev.')}
                </div>
            ) : (
                <div className="divide-y rounded-xl border">
                    {services.map((service) => (
                        <div
                            key={service.id}
                            className="flex items-start gap-3 p-3"
                        >
                            <div className="min-w-0 flex-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-medium">
                                        {service.name}
                                    </span>
                                    {!service.is_active && (
                                        <Badge variant="secondary">
                                            {t('Izklopljena')}
                                        </Badge>
                                    )}
                                </div>
                                <p className="flex flex-wrap gap-x-4 text-xs text-muted-foreground">
                                    <span>
                                        {t(':count min', {
                                            count: service.duration_minutes,
                                        })}
                                    </span>
                                    {service.buffer_minutes > 0 && (
                                        <span>
                                            {t('+ :count min priprave', {
                                                count: service.buffer_minutes,
                                            })}
                                        </span>
                                    )}
                                    <span>{formatPrice(service.price)}</span>
                                    <span>
                                        {t('Izvajalci:')}{' '}
                                        {resourceNames(service.resource_ids)}
                                    </span>
                                </p>
                            </div>
                            {can.edit && (
                                <div className="flex gap-1">
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        aria-label={t('Uredi')}
                                        onClick={() => setEditing(service)}
                                    >
                                        <Pencil />
                                    </Button>
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        aria-label={t('Izbriši')}
                                        onClick={() => destroy(service)}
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
                <ServiceDialog
                    {...props}
                    service={editing === 'new' ? null : editing}
                    onClose={() => setEditing(null)}
                />
            )}
        </div>
    );
}

function ServiceDialog({
    type,
    resources,
    service,
    onClose,
}: OfferEditProps & { service: OfferService | null; onClose: () => void }) {
    const form = useForm({
        name: service?.name ?? '',
        description: service?.description ?? '',
        duration_minutes: service?.duration_minutes ?? 30,
        buffer_minutes: service?.buffer_minutes ?? 0,
        price: service?.price ?? null,
        is_active: service?.is_active ?? true,
        resource_ids: service?.resource_ids ?? ([] as number[]),
    });
    const d = form.data;
    const e = form.errors;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (service) {
            form.put(ServiceController.update(service.id).url, options);
        } else {
            form.post(ServiceController.store(type.slug).url, options);
        }
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {service ? service.name : t('Nova storitev')}
                        </DialogTitle>
                    </DialogHeader>

                    <Field label={t('Ime')} htmlFor="s-name" error={e.name}>
                        <Input
                            id="s-name"
                            value={d.name}
                            onChange={(ev) =>
                                form.setData('name', ev.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label={t('Opis')}
                        htmlFor="s-description"
                        error={e.description}
                    >
                        <Textarea
                            id="s-description"
                            rows={2}
                            value={d.description}
                            onChange={(ev) =>
                                form.setData('description', ev.target.value)
                            }
                        />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field
                            label={t('Trajanje (min)')}
                            htmlFor="s-duration"
                            error={e.duration_minutes}
                        >
                            <Input
                                id="s-duration"
                                type="number"
                                min={5}
                                step={5}
                                value={d.duration_minutes}
                                onChange={(ev) =>
                                    form.setData(
                                        'duration_minutes',
                                        Number(ev.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t('Priprava (min)')}
                            htmlFor="s-buffer"
                            error={e.buffer_minutes}
                            hint={t('Vir je še zaseden.')}
                        >
                            <Input
                                id="s-buffer"
                                type="number"
                                min={0}
                                step={5}
                                value={d.buffer_minutes}
                                onChange={(ev) =>
                                    form.setData(
                                        'buffer_minutes',
                                        Number(ev.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t('Cena (€)')}
                            htmlFor="s-price"
                            error={e.price}
                        >
                            <Input
                                id="s-price"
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
                    </div>
                    {resources.length > 0 && (
                        <Field
                            label={t('Izvajalci')}
                            hint={
                                d.resource_ids.length === 0
                                    ? t('Brez izbire storitev izvajajo vsi.')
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
                    <CheckRow
                        id="s-active"
                        checked={d.is_active}
                        onChange={(v) => form.setData('is_active', v)}
                        label={t('Vklopljena')}
                    />

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={onClose}>
                            {t('Prekliči')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {t('Shrani')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

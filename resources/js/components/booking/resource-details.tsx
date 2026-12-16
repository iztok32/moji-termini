import {
    ChevronLeft,
    ChevronRight,
    ImageOff,
    Images,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { formatPrice } from '@/components/offer/form';
import RichText from '@/components/rich-text';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { amenityIcon } from '@/lib/amenity-icons';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { PickerResource, PickerType } from '@/types/booking';

/** Ali ima vir kaj za predstavitev (fotografije, opis, opremo). */
export function hasDetails(r: PickerResource): boolean {
    return (
        r.photos.length > 0 || !!r.description_html || r.amenities.length > 0
    );
}

/** Enota cene: noč, dan ali ura (samo pri nočitvah in urnem najemu). */
export function priceUnit(type: PickerType): string | null {
    if (type.booking_mode === 'hourly') {
        return t('ura');
    }

    if (type.booking_mode === 'nightly') {
        return type.nightly_unit === 'day' ? t('dan') : t('noč');
    }

    return null;
}

/**
 * Predstavitev virov na strani rezervacije (sobe, hiške, avti …): naslovna fotografija, cena,
 * izbor opreme in okno s podrobnostmi. Prikaže se le, če ima vsaj en vir kaj pokazati.
 */
export function ResourceShowcase({
    type,
    resources,
}: {
    type: PickerType;
    resources: PickerResource[];
}) {
    const [openId, setOpenId] = useState<number | null>(null);
    const open = resources.find((r) => r.id === openId) ?? null;
    const unit = priceUnit(type);

    if (!resources.some(hasDetails)) {
        return null;
    }

    return (
        <section className="space-y-3">
            <h2 className="text-lg font-semibold tracking-tight">
                {type.resource_label}
            </h2>
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {resources.map((r) => (
                    <button
                        key={r.id}
                        type="button"
                        onClick={() => setOpenId(r.id)}
                        className="group flex flex-col overflow-hidden rounded-xl border bg-card text-left transition hover:border-primary/50 hover:shadow-sm"
                    >
                        <div className="relative aspect-[4/3] w-full overflow-hidden bg-muted">
                            {r.photos.length > 0 ? (
                                <img
                                    src={r.photos[0].thumb_url}
                                    alt={r.name}
                                    loading="lazy"
                                    className="size-full object-cover transition duration-300 group-hover:scale-[1.03]"
                                />
                            ) : (
                                <div className="flex size-full items-center justify-center text-muted-foreground">
                                    <ImageOff className="size-8 opacity-40" />
                                </div>
                            )}
                            {r.photos.length > 1 && (
                                <span className="absolute right-2 bottom-2 inline-flex items-center gap-1 rounded-md bg-black/60 px-1.5 py-0.5 text-xs text-white">
                                    <Images className="size-3" />
                                    {r.photos.length}
                                </span>
                            )}
                        </div>
                        <div className="flex flex-1 flex-col gap-2 p-3">
                            <div className="flex items-start justify-between gap-2">
                                <span className="font-medium">{r.name}</span>
                                {unit && r.price !== null && (
                                    <span className="text-sm font-semibold whitespace-nowrap">
                                        {formatPrice(r.price)}
                                        <span className="text-xs font-normal text-muted-foreground">
                                            /{unit}
                                        </span>
                                    </span>
                                )}
                            </div>
                            {r.max_guests && (
                                <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                                    <Users className="size-3" />
                                    {t('do :count oseb', {
                                        count: r.max_guests,
                                    })}
                                </span>
                            )}
                            {r.amenities.length > 0 && (
                                <span className="flex flex-wrap items-center gap-2 text-muted-foreground">
                                    {r.amenities.slice(0, 6).map((a) => {
                                        const Icon = amenityIcon(a.key);

                                        return (
                                            <Icon
                                                key={a.label}
                                                className="size-4"
                                                aria-label={a.label}
                                            >
                                                <title>{a.label}</title>
                                            </Icon>
                                        );
                                    })}
                                    {r.amenities.length > 6 && (
                                        <span className="text-xs">
                                            +{r.amenities.length - 6}
                                        </span>
                                    )}
                                </span>
                            )}
                            <span className="mt-auto pt-1 text-xs font-medium text-primary">
                                {t('Podrobnosti')} →
                            </span>
                        </div>
                    </button>
                ))}
            </div>

            {open && (
                <ResourceDetailsDialog
                    resource={open}
                    unit={unit}
                    onClose={() => setOpenId(null)}
                />
            )}
        </section>
    );
}

export function ResourceDetailsDialog({
    resource: r,
    unit,
    onClose,
}: {
    resource: PickerResource;
    unit: string | null;
    onClose: () => void;
}) {
    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 pr-6">
                        <span>{r.name}</span>
                        {unit && r.price !== null && (
                            <span className="text-base font-semibold">
                                {formatPrice(r.price)}
                                <span className="text-sm font-normal text-muted-foreground">
                                    /{unit}
                                </span>
                            </span>
                        )}
                    </DialogTitle>
                    <DialogDescription className="flex flex-wrap gap-x-4 gap-y-1">
                        {r.max_guests && (
                            <span className="inline-flex items-center gap-1">
                                <Users className="size-3.5" />
                                {t('do :count oseb', { count: r.max_guests })}
                            </span>
                        )}
                        {r.properties.map((p) => (
                            <span key={p.label}>
                                {p.label}:{' '}
                                <span className="text-foreground">
                                    {p.value}
                                </span>
                            </span>
                        ))}
                    </DialogDescription>
                </DialogHeader>

                {r.photos.length > 0 && <Gallery resource={r} />}

                {r.description_html && <RichText html={r.description_html} />}

                {r.amenities.length > 0 && (
                    <div>
                        <h3 className="mb-3 text-sm font-semibold">
                            {t('Oprema')}
                        </h3>
                        <ul className="grid grid-cols-1 gap-x-6 gap-y-2.5 text-sm sm:grid-cols-2">
                            {r.amenities.map((a) => {
                                const Icon = amenityIcon(a.key);

                                return (
                                    <li
                                        key={a.label}
                                        className="flex items-center gap-2.5"
                                    >
                                        <Icon className="size-4 shrink-0 text-muted-foreground" />
                                        {a.label}
                                    </li>
                                );
                            })}
                        </ul>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}

/** Galerija: velika fotografija s puščicami in vrsta sličic. */
function Gallery({ resource }: { resource: PickerResource }) {
    const photos = resource.photos;
    const [index, setIndex] = useState(0);
    const photo = photos[index];
    const go = (delta: number) =>
        setIndex((i) => (i + delta + photos.length) % photos.length);

    return (
        <div
            className="space-y-2"
            onKeyDown={(e) => {
                if (e.key === 'ArrowLeft') {
                    go(-1);
                } else if (e.key === 'ArrowRight') {
                    go(1);
                }
            }}
        >
            <div className="relative aspect-[3/2] overflow-hidden rounded-lg bg-muted">
                <img
                    src={photo.url}
                    alt={`${resource.name} (${index + 1}/${photos.length})`}
                    className="size-full object-contain"
                />
                {photos.length > 1 && (
                    <>
                        <Button
                            type="button"
                            size="icon"
                            variant="secondary"
                            className="absolute top-1/2 left-2 -translate-y-1/2 rounded-full opacity-90"
                            aria-label={t('Prejšnja')}
                            onClick={() => go(-1)}
                        >
                            <ChevronLeft />
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="secondary"
                            className="absolute top-1/2 right-2 -translate-y-1/2 rounded-full opacity-90"
                            aria-label={t('Naslednja')}
                            onClick={() => go(1)}
                        >
                            <ChevronRight />
                        </Button>
                        <span className="absolute right-2 bottom-2 rounded-md bg-black/60 px-1.5 py-0.5 text-xs text-white">
                            {index + 1} / {photos.length}
                        </span>
                    </>
                )}
            </div>
            {photos.length > 1 && (
                <div className="flex gap-2 overflow-x-auto pb-1">
                    {photos.map((p, i) => (
                        <button
                            key={p.id}
                            type="button"
                            onClick={() => setIndex(i)}
                            aria-label={`${i + 1}`}
                            className={cn(
                                'h-14 w-20 shrink-0 overflow-hidden rounded-md border-2 transition',
                                i === index
                                    ? 'border-primary'
                                    : 'border-transparent opacity-70 hover:opacity-100',
                            )}
                        >
                            <img
                                src={p.thumb_url}
                                alt=""
                                loading="lazy"
                                className="size-full object-cover"
                            />
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}

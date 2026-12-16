import { router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    ImagePlus,
    Loader2,
    Trash2,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import ResourcePhotoController from '@/actions/App/Http/Controllers/Company/ResourcePhotoController';
import { Button } from '@/components/ui/button';
import { firstError } from '@/lib/format';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { ResourcePhoto } from '@/types/offer';

const MAX_PHOTOS = 20;

/**
 * Fotografije vira: nalaganje (takoj ob izbiri), vrstni red s puščicama in brisanje.
 * Prva fotografija je naslovna.
 */
export default function ResourcePhotos({
    resourceId,
    photos,
    onUploadingChange,
}: {
    resourceId: number;
    photos: ResourcePhoto[];
    /** Med nalaganjem naj obrazec vira ne oddaja (sicer bi prekinil nalaganje). */
    onUploadingChange?: (uploading: boolean) => void;
}) {
    const input = useRef<HTMLInputElement>(null);
    const [uploading, setUploadingState] = useState(false);
    const setUploading = (value: boolean) => {
        setUploadingState(value);
        onUploadingChange?.(value);
    };
    const options = {
        preserveScroll: true,
        preserveState: true,
        onError: (errors: Record<string, string>) =>
            toast.error(firstError(errors)),
    };

    const upload = (files: FileList | null) => {
        if (!files || files.length === 0) {
            return;
        }

        router.post(
            ResourcePhotoController.store(resourceId).url,
            { photos: Array.from(files) },
            {
                ...options,
                forceFormData: true,
                // Neodvisna zahteva: drug obisk (npr. shranjevanje vira) je ne prekliče
                async: true,
                onStart: () => setUploading(true),
                onFinish: () => {
                    setUploading(false);

                    if (input.current) {
                        input.current.value = '';
                    }
                },
            },
        );
    };

    const move = (index: number, delta: number) => {
        const ids = photos.map((p) => p.id);
        const [id] = ids.splice(index, 1);
        ids.splice(index + delta, 0, id);
        router.put(
            ResourcePhotoController.reorder(resourceId).url,
            { ids },
            options,
        );
    };

    const destroy = (photo: ResourcePhoto) => {
        if (confirm(t('Izbrišem fotografijo?'))) {
            router.delete(
                ResourcePhotoController.destroy(photo.id).url,
                options,
            );
        }
    };

    return (
        <div className="grid gap-2">
            {photos.length > 0 && (
                <div className="grid grid-cols-3 gap-2 sm:grid-cols-4">
                    {photos.map((photo, index) => (
                        <div
                            key={photo.id}
                            className="group relative aspect-[4/3] overflow-hidden rounded-md border bg-muted"
                        >
                            <img
                                src={photo.thumb_url}
                                alt=""
                                className="size-full object-cover"
                                loading="lazy"
                            />
                            {index === 0 && (
                                <span className="absolute top-1 left-1 rounded bg-background/90 px-1.5 py-0.5 text-[10px] font-medium">
                                    {t('Naslovna')}
                                </span>
                            )}
                            <div className="absolute inset-x-0 bottom-0 flex justify-between bg-gradient-to-t from-black/60 to-transparent p-1 opacity-100 transition sm:opacity-0 sm:group-focus-within:opacity-100 sm:group-hover:opacity-100">
                                <span className="flex">
                                    <PhotoButton
                                        label={t('Premakni levo')}
                                        disabled={index === 0}
                                        onClick={() => move(index, -1)}
                                    >
                                        <ChevronLeft />
                                    </PhotoButton>
                                    <PhotoButton
                                        label={t('Premakni desno')}
                                        disabled={index === photos.length - 1}
                                        onClick={() => move(index, 1)}
                                    >
                                        <ChevronRight />
                                    </PhotoButton>
                                </span>
                                <PhotoButton
                                    label={t('Izbriši')}
                                    onClick={() => destroy(photo)}
                                >
                                    <Trash2 />
                                </PhotoButton>
                            </div>
                        </div>
                    ))}
                </div>
            )}

            <input
                ref={input}
                type="file"
                accept="image/jpeg,image/png,image/webp"
                multiple
                className="hidden"
                onChange={(e) => upload(e.target.files)}
            />
            <div className="flex items-center gap-3">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={uploading || photos.length >= MAX_PHOTOS}
                    onClick={() => input.current?.click()}
                >
                    {uploading ? (
                        <Loader2 className="animate-spin" />
                    ) : (
                        <ImagePlus />
                    )}
                    {uploading ? t('Nalagam …') : t('Dodaj fotografije')}
                </Button>
                <span className="text-xs text-muted-foreground">
                    {t('JPG, PNG ali WebP, do 15 MB; največ :max.', {
                        max: MAX_PHOTOS,
                    })}
                </span>
            </div>
        </div>
    );
}

function PhotoButton({
    label,
    disabled,
    onClick,
    children,
}: {
    label: string;
    disabled?: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            title={label}
            aria-label={label}
            disabled={disabled}
            onClick={onClick}
            className={cn(
                'flex size-7 items-center justify-center rounded text-white hover:bg-white/20 disabled:opacity-30 [&_svg]:size-4',
            )}
        >
            {children}
        </button>
    );
}

import { cn } from '@/lib/utils';

/** Merilnik zasedenosti 0–100 % (enobarven, sled v ozadju). */
export function LoadBar({
    load,
    className,
}: {
    load: number | null;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'h-1.5 overflow-hidden rounded-full bg-muted',
                className,
            )}
            aria-hidden
        >
            {load !== null && load > 0 && (
                <div
                    className="h-full rounded-full bg-(--viz-series)"
                    style={{
                        width: `${Math.max(3, Math.min(100, load * 100))}%`,
                    }}
                />
            )}
        </div>
    );
}

/** Ozadje celice po zasedenosti: od prazne do polne barve serije. */
export function loadTint(load: number | null): string | undefined {
    if (load === null) {
        return undefined;
    }

    return `color-mix(in oklab, var(--viz-series) ${Math.round(12 + Math.min(1, load) * 78)}%, var(--muted))`;
}

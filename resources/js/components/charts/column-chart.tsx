import { useCallback, useId, useState } from 'react';
import { t } from '@/lib/i18n';

export type ColumnDatum = { key: string; label: string; value: number };

const HEIGHT = 180;
const PAD = { top: 12, right: 8, bottom: 24, left: 32 };

/** Okrogle vrednosti za os y (0, 5, 10 … ali 0, 20, 40 …). */
function ticks(max: number): number[] {
    if (max <= 0) {
        return [0, 1];
    }
    const raw = max / 4;
    const magnitude = 10 ** Math.floor(Math.log10(raw));
    const step =
        [1, 2, 5, 10].map((m) => m * magnitude).find((s) => s >= raw) ?? raw;
    const top = Math.ceil(max / step) * step;

    return Array.from(
        { length: Math.round(top / step) + 1 },
        (_, i) => i * step,
    );
}

/** Stolpec z zaobljenim vrhom (4 px) in ravnim dnom na osnovnici. */
function columnPath(x: number, y: number, w: number, h: number): string {
    const r = Math.min(4, w / 2, h);

    return `M${x},${y + h} V${y + r} Q${x},${y} ${x + r},${y} H${x + w - r} Q${x + w},${y} ${x + w},${y + r} V${y + h} Z`;
}

/**
 * Stolpčni graf ene serije (npr. število na dan): os y z okroglimi vrednostmi, oznaka
 * na vsakem n-tem dnevu, tooltip ob premiku miške ali fokusu in tabela kot dostopna
 * alternativa.
 */
export function ColumnChart({
    data,
    title,
    valueLabel,
    labelEvery = 7,
}: {
    data: ColumnDatum[];
    /** Opis grafa za bralnike zaslona in naslov tabele */
    title: string;
    /** Ime vrednosti v tooltipu in tabeli (npr. "Rezervacije") */
    valueLabel: string;
    labelEvery?: number;
}) {
    const id = useId();
    const [width, setWidth] = useState(600);
    const [active, setActive] = useState<number | null>(null);

    // širina sledi vsebniku (graf je odziven)
    const measure = useCallback((node: HTMLDivElement | null) => {
        if (!node) {
            return;
        }
        const observer = new ResizeObserver(([entry]) =>
            setWidth(Math.max(240, entry.contentRect.width)),
        );
        observer.observe(node);

        return () => observer.disconnect();
    }, []);

    const values = data.map((d) => d.value);
    const axis = ticks(Math.max(...values, 0));
    const top = axis[axis.length - 1];
    const plotW = width - PAD.left - PAD.right;
    const plotH = HEIGHT - PAD.top - PAD.bottom;
    const band = plotW / Math.max(1, data.length);
    const barW = Math.max(2, Math.min(24, band - 2));
    const y = (v: number) => PAD.top + plotH - (v / top) * plotH;
    const current = active === null ? null : data[active];

    return (
        <div>
            <div ref={measure} className="relative">
                <svg
                    width={width}
                    height={HEIGHT}
                    role="img"
                    aria-labelledby={`${id}-title`}
                    className="block overflow-visible"
                    onPointerLeave={() => setActive(null)}
                >
                    <title id={`${id}-title`}>{title}</title>
                    {axis.map((tick) => (
                        <g key={tick}>
                            <line
                                x1={PAD.left}
                                x2={width - PAD.right}
                                y1={y(tick)}
                                y2={y(tick)}
                                className="stroke-border"
                                strokeWidth={1}
                            />
                            <text
                                x={PAD.left - 6}
                                y={y(tick)}
                                dy="0.32em"
                                textAnchor="end"
                                className="fill-muted-foreground text-[11px] tabular-nums"
                            >
                                {tick}
                            </text>
                        </g>
                    ))}
                    {data.map((d, i) => {
                        const x = PAD.left + i * band + (band - barW) / 2;
                        const h = (d.value / top) * plotH;

                        return (
                            <g
                                key={d.key}
                                tabIndex={0}
                                role="presentation"
                                className="outline-none"
                                onPointerEnter={() => setActive(i)}
                                onFocus={() => setActive(i)}
                                onBlur={() => setActive(null)}
                            >
                                {/* zadetna površina: cel pas dneva, ne samo stolpec */}
                                <rect
                                    x={PAD.left + i * band}
                                    y={PAD.top}
                                    width={band}
                                    height={plotH}
                                    fill="transparent"
                                />
                                {h > 0 && (
                                    <path
                                        d={columnPath(x, y(d.value), barW, h)}
                                        fill="var(--viz-series)"
                                        opacity={
                                            active === null || active === i
                                                ? 1
                                                : 0.55
                                        }
                                    />
                                )}
                                {i % labelEvery === 0 && (
                                    <text
                                        x={x + barW / 2}
                                        y={HEIGHT - 6}
                                        textAnchor="middle"
                                        className="fill-muted-foreground text-[11px]"
                                    >
                                        {d.label}
                                    </text>
                                )}
                            </g>
                        );
                    })}
                </svg>

                {current && active !== null && (
                    <div
                        role="status"
                        className="pointer-events-none absolute z-10 -translate-x-1/2 rounded-md border bg-popover px-2.5 py-1.5 text-xs shadow-md"
                        style={{
                            left: Math.min(
                                Math.max(
                                    PAD.left + active * band + band / 2,
                                    60,
                                ),
                                width - 60,
                            ),
                            top: Math.max(0, y(current.value) - 52),
                        }}
                    >
                        <div className="text-sm font-semibold tabular-nums">
                            {current.value}
                        </div>
                        <div className="flex items-center gap-1.5 text-muted-foreground">
                            <span
                                className="inline-block h-0.5 w-3 rounded"
                                style={{ background: 'var(--viz-series)' }}
                            />
                            {valueLabel} · {current.label}
                        </div>
                    </div>
                )}
            </div>

            <details className="mt-2 text-xs text-muted-foreground">
                <summary className="cursor-pointer select-none">
                    {t('Prikaži tabelo')}
                </summary>
                <table className="mt-2 w-full max-w-xs">
                    <caption className="sr-only">{title}</caption>
                    <thead>
                        <tr>
                            <th className="text-left font-medium">
                                {t('Dan')}
                            </th>
                            <th className="text-right font-medium">
                                {valueLabel}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {data.map((d) => (
                            <tr key={d.key}>
                                <td>{d.label}</td>
                                <td className="text-right tabular-nums">
                                    {d.value}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </details>
        </div>
    );
}

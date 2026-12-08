import type { CSSProperties } from 'react';
import { DEMO_OFFERS, tint } from '@/lib/colors';
import { offerIcon } from '@/lib/offer-icons';
import { cn } from '@/lib/utils';

// Lebdeče ikone ponudbe samo ob robovih, da ne motijo vsebine
const FLOATING = [
    { top: '6%', left: '46%', size: 'size-5', rotate: 12, delay: '-1s' },
    { top: '16%', left: '2%', size: 'size-6', rotate: -10, delay: '-4s' },
    { top: '8%', left: '93%', size: 'size-5', rotate: -14, delay: '-7s' },
    { top: '88%', left: '96%', size: 'size-4', rotate: 8, delay: '-2s' },
];

/**
 * Barvno ozadje javnih strani: premikajoči se zamegljeni oblaki, mreža in lebdeče ikone ponudbe.
 */
export default function AuroraBackground({
    icons = true,
    className,
}: {
    icons?: boolean;
    className?: string;
}) {
    const blob = (i: number) => DEMO_OFFERS[i % DEMO_OFFERS.length].color;

    return (
        <div
            aria-hidden
            className={cn('pointer-events-none absolute inset-0', className)}
        >
            <div
                className="absolute top-[5%] left-[10%] size-80 animate-blob rounded-full blur-3xl"
                style={{ background: tint(blob(0), 30) }}
            />
            <div
                className="absolute top-[20%] right-[8%] size-96 animate-blob rounded-full blur-3xl [animation-delay:-4s]"
                style={{ background: tint(blob(1), 28) }}
            />
            <div
                className="absolute bottom-0 left-[30%] size-80 animate-blob rounded-full blur-3xl [animation-delay:-8s]"
                style={{ background: tint(blob(2), 28) }}
            />
            <div className="absolute inset-0 [background-image:linear-gradient(to_right,var(--border)_1px,transparent_1px),linear-gradient(to_bottom,var(--border)_1px,transparent_1px)] [mask-image:radial-gradient(ellipse_at_center,black_20%,transparent_70%)] [background-size:48px_48px]" />

            {icons &&
                FLOATING.map((f, i) => {
                    const offer = DEMO_OFFERS[i % DEMO_OFFERS.length];
                    const Icon = offerIcon(offer.icon);

                    return (
                        <span
                            key={i}
                            className="absolute hidden animate-float md:block"
                            style={{
                                top: f.top,
                                left: f.left,
                                animationDelay: f.delay,
                            }}
                        >
                            <span
                                className="flex items-center justify-center rounded-2xl border bg-card/60 p-3 shadow-lg backdrop-blur"
                                style={
                                    {
                                        rotate: `${f.rotate}deg`,
                                        color: offer.color,
                                    } as CSSProperties
                                }
                            >
                                <Icon className={f.size} />
                            </span>
                        </span>
                    );
                })}
        </div>
    );
}

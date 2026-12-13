// Slike na levi strani strani za prijavo — vsaka vrsta strani ima svojo, da je takoj jasno, kje smo.
import {
    Check,
    CircleCheck,
    KeyRound,
    Mail,
    Send,
    ShieldCheck,
    UserPlus,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { DEMO_OFFERS, tint } from '@/lib/colors';
import { offerIcon } from '@/lib/offer-icons';
import { cn } from '@/lib/utils';
import { intlLocale, lt, t } from '@/lib/i18n';

export type AuthVisual = 'week' | 'offer' | 'email' | 'password';

const glass = 'rounded-2xl border bg-card/70 shadow-xl backdrop-blur-xl';
const tilt = '[transform:perspective(1400px)_rotateY(8deg)_rotateX(2deg)]';

export function AuthVisualFor({ visual }: { visual: AuthVisual }) {
    switch (visual) {
        case 'offer':
            return <OfferVisual />;
        case 'email':
            return <EmailVisual />;
        case 'password':
            return <PasswordVisual />;
        default:
            return <WeekVisual />;
    }
}

/** Lebdeče obvestilo čez spodnji levi rob slike. */
function Toast({
    icon,
    title,
    detail,
    tone = 'emerald',
}: {
    icon: ReactNode;
    title: string;
    detail: ReactNode;
    tone?: 'emerald' | 'primary';
}) {
    return (
        <div className="absolute -bottom-6 -left-6 flex animate-float items-center gap-3 rounded-2xl border bg-card/85 py-3 pr-5 pl-3 shadow-2xl backdrop-blur-xl">
            <span
                className={cn(
                    'flex size-10 items-center justify-center rounded-xl [&>svg]:size-5',
                    tone === 'emerald'
                        ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                        : 'bg-primary/15 text-primary',
                )}
            >
                {icon}
            </span>
            <div className="text-sm leading-tight">
                <div className="font-medium">{title}</div>
                <div className="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground">
                    {detail}
                </div>
            </div>
        </div>
    );
}

/* ── Prijava: ta teden z rezervacijami ─────────────────────────────── */

// Izmišljene rezervacije (dan, začetek in trajanje v urah od 9:00)
const EVENTS = [
    { day: 0, start: 1, len: 2 },
    { day: 0, start: 4, len: 1.5 },
    { day: 1, start: 0, len: 1.5 },
    { day: 1, start: 2.5, len: 3 },
    { day: 2, start: 1.5, len: 2 },
    { day: 2, start: 5, len: 1 },
    { day: 3, start: 0.5, len: 1 },
    { day: 3, start: 3, len: 2.5 },
    { day: 4, start: 2, len: 2 },
    { day: 4, start: 4.5, len: 1.5 },
];
const HOURS = [9, 10, 11, 12, 13, 14, 15];
const ROW = 52; // px na uro

export function WeekVisual() {
    const now = new Date();
    const monday = new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate() - ((now.getDay() + 6) % 7),
    );
    const days = Array.from(
        { length: 5 },
        (_, i) =>
            new Date(
                monday.getFullYear(),
                monday.getMonth(),
                monday.getDate() + i,
            ),
    );
    const weekday = new Intl.DateTimeFormat(intlLocale(), { weekday: 'short' });
    const todayIndex = (now.getDay() + 6) % 7;
    const featured = DEMO_OFFERS[0];
    const FeaturedIcon = offerIcon(featured.icon);

    return (
        <>
            <div className={cn(glass, tilt, 'p-4')}>
                <div className="grid grid-cols-[40px_repeat(5,1fr)] gap-x-2">
                    <div />
                    {days.map((d, i) => (
                        <div key={i} className="pb-3 text-center">
                            <div className="text-xs text-muted-foreground uppercase">
                                {weekday.format(d)}
                            </div>
                            <div
                                className={cn(
                                    'mx-auto mt-1 flex size-7 items-center justify-center rounded-full text-sm font-medium',
                                    i === todayIndex &&
                                        'bg-primary text-primary-foreground',
                                )}
                            >
                                {d.getDate()}
                            </div>
                        </div>
                    ))}

                    <div
                        className="relative"
                        style={{ height: ROW * (HOURS.length - 0.5) }}
                    >
                        {HOURS.map((h, i) => (
                            <span
                                key={h}
                                className="absolute right-1 -translate-y-1/2 text-[10px] text-muted-foreground"
                                style={{ top: i * ROW }}
                            >
                                {h}:00
                            </span>
                        ))}
                    </div>
                    {days.map((_, day) => (
                        <div
                            key={day}
                            className="relative rounded-lg bg-muted/40"
                            style={{ height: ROW * (HOURS.length - 0.5) }}
                        >
                            {HOURS.map((h, i) => (
                                <div
                                    key={h}
                                    className="absolute inset-x-0 border-t border-dashed border-border/70"
                                    style={{ top: i * ROW }}
                                />
                            ))}
                            {EVENTS.filter((e) => e.day === day).map((e, i) => {
                                const offer =
                                    DEMO_OFFERS[
                                        (day * 2 + i) % DEMO_OFFERS.length
                                    ];
                                const Icon = offerIcon(offer.icon);

                                return (
                                    <div
                                        key={i}
                                        className="absolute inset-x-1 overflow-hidden rounded-md border-l-[3px] px-1.5 py-1 text-[11px] leading-tight"
                                        style={{
                                            top: e.start * ROW + 2,
                                            height: e.len * ROW - 4,
                                            borderColor: offer.color,
                                            background: tint(offer.color, 16),
                                        }}
                                    >
                                        <div
                                            className="flex items-center gap-1 font-medium"
                                            style={{ color: offer.color }}
                                        >
                                            <Icon className="size-3 shrink-0" />
                                            <span className="truncate">
                                                {t(offer.name)}
                                            </span>
                                        </div>
                                        <div className="text-muted-foreground">
                                            {HOURS[0] + Math.floor(e.start)}:
                                            {e.start % 1 ? '30' : '00'}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    ))}
                </div>
            </div>

            <Toast
                icon={<CircleCheck />}
                title={t('Rezervacija potrjena')}
                detail={
                    <>
                        <span style={{ color: featured.color }}>
                            <FeaturedIcon className="size-3" />
                        </span>
                        {t(featured.name)} · 10:00
                    </>
                }
            />
        </>
    );
}

/* ── Registracija: ponudba s prostimi termini ─────────────────────── */

const SLOTS = [
    ['9:00', '10:30', '14:00'],
    ['8:30', '12:00', '16:30'],
    ['10:00', '13:30', '17:00'],
];

export function OfferVisual() {
    return (
        <>
            <div className={cn('grid grid-cols-2 gap-3 pb-10', tilt)}>
                {DEMO_OFFERS.map((offer, i) => {
                    const Icon = offerIcon(offer.icon);

                    return (
                        <div
                            key={t(offer.name)}
                            className={cn(
                                glass,
                                'p-4',
                                i % 2 === 1 && 'translate-y-6',
                            )}
                        >
                            <div className="flex items-center gap-3">
                                <span
                                    className="flex size-10 shrink-0 items-center justify-center rounded-xl"
                                    style={{
                                        background: tint(offer.color, 15),
                                        color: offer.color,
                                    }}
                                >
                                    <Icon className="size-5" />
                                </span>
                                <span className="truncate font-medium">
                                    {t(offer.name)}
                                </span>
                            </div>
                            <div className="mt-4 flex gap-1.5">
                                {SLOTS[i % SLOTS.length].map((slot, j) => (
                                    <span
                                        key={slot}
                                        className="flex-1 rounded-md border py-1 text-center text-xs"
                                        style={
                                            j === 1
                                                ? {
                                                      background: offer.color,
                                                      borderColor: offer.color,
                                                      color: 'white',
                                                  }
                                                : undefined
                                        }
                                    >
                                        {slot}
                                    </span>
                                ))}
                            </div>
                        </div>
                    );
                })}
            </div>

            <Toast
                tone="primary"
                icon={<UserPlus />}
                title={t('Račun je pripravljen')}
                detail={t('Rezervirajte pri vseh podjetjih')}
            />
        </>
    );
}

/* ── Pozabljeno geslo in potrditev e-pošte: sporočilo v nabiralniku ── */

export function EmailVisual() {
    return (
        <>
            <div className={cn(glass, tilt, 'overflow-hidden')}>
                <div className="flex items-center gap-2 border-b bg-muted/40 px-5 py-3">
                    <span className="size-3 rounded-full bg-red-400/70" />
                    <span className="size-3 rounded-full bg-amber-400/70" />
                    <span className="size-3 rounded-full bg-emerald-400/70" />
                    <span className="ml-3 flex items-center gap-1.5 text-xs text-muted-foreground">
                        <Mail className="size-3.5" />
                        {t('Prejeto')}
                    </span>
                </div>

                <div className="p-6 pb-16">
                    <div className="flex items-center gap-3">
                        <span className="flex size-11 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-foreground">
                            M
                        </span>
                        <div className="min-w-0">
                            <div className="truncate font-medium">
                                {t('Moji termini')}
                            </div>
                            <div className="text-xs text-muted-foreground">
                                {t('zame · pravkar')}
                            </div>
                        </div>
                    </div>

                    <div className="mt-5 text-lg font-semibold">
                        {t('Vaša povezava je tukaj')}
                    </div>
                    <div className="mt-4 space-y-2">
                        <div className="h-2.5 w-11/12 rounded-full bg-muted" />
                        <div className="h-2.5 w-4/5 rounded-full bg-muted" />
                        <div className="h-2.5 w-2/3 rounded-full bg-muted" />
                    </div>
                    <div className="mt-6 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground shadow-lg shadow-primary/25">
                        {t('Odpri povezavo')}
                    </div>
                    <div className="mt-6 space-y-2">
                        <div className="h-2 w-3/4 rounded-full bg-muted/70" />
                        <div className="h-2 w-1/2 rounded-full bg-muted/70" />
                    </div>
                </div>
            </div>

            <Toast
                icon={<Send />}
                title={t('E-pošta je poslana')}
                detail={t('Preverite tudi mapo z neželeno pošto.')}
            />
        </>
    );
}

/* ── Novo geslo in potrditev gesla: moč gesla ──────────────────────── */

const TIPS = [
    lt('Vsaj 8 znakov'),
    lt('Velike in male črke'),
    lt('Številka ali simbol'),
    lt('Ni uporabljeno drugje'),
];

export function PasswordVisual() {
    return (
        <>
            <div className={cn(glass, tilt, 'p-8 pb-16')}>
                <div className="flex items-center gap-4">
                    <span className="flex size-14 items-center justify-center rounded-2xl bg-primary/15 text-primary">
                        <KeyRound className="size-7" />
                    </span>
                    <div>
                        <div className="font-semibold">{t('Moč gesla')}</div>
                        <div className="text-sm text-emerald-600 dark:text-emerald-400">
                            {t('Močno')}
                        </div>
                    </div>
                </div>

                <div className="mt-6 flex h-12 items-center gap-1.5 rounded-xl border bg-background/60 px-4">
                    {Array.from({ length: 14 }, (_, i) => (
                        <span
                            key={i}
                            className="size-2.5 rounded-full bg-foreground/70"
                        />
                    ))}
                    <span className="ml-0.5 h-5 w-px animate-pulse bg-primary" />
                </div>

                <div className="mt-4 grid grid-cols-4 gap-1.5">
                    {[0, 1, 2, 3].map((i) => (
                        <span
                            key={i}
                            className={cn(
                                'h-1.5 rounded-full',
                                i < 3 ? 'bg-emerald-500' : 'bg-muted',
                            )}
                        />
                    ))}
                </div>

                <ul className="mt-6 space-y-2.5 text-sm">
                    {TIPS.map((tip, i) => (
                        <li key={tip} className="flex items-center gap-2.5">
                            <span
                                className={cn(
                                    'flex size-5 items-center justify-center rounded-full',
                                    i < 3
                                        ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                                        : 'bg-muted text-muted-foreground',
                                )}
                            >
                                <Check className="size-3" />
                            </span>
                            <span
                                className={i < 3 ? '' : 'text-muted-foreground'}
                            >
                                {t(tip)}
                            </span>
                        </li>
                    ))}
                </ul>
            </div>

            <Toast
                icon={<ShieldCheck />}
                title={t('Račun je zaščiten')}
                detail={t('Geslo poznate samo vi.')}
            />
        </>
    );
}

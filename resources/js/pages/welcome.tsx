import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import {
    ArrowRight,
    Building2,
    CalendarCheck,
    Mail,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';
import PlanCard from '@/components/plan-card';
import type { Billing } from '@/components/plan-card';
import AuroraBackground from '@/components/public/aurora-background';
import { WeekVisual } from '@/components/public/auth-visuals';
import PublicHeader from '@/components/public/public-header';
import { Button } from '@/components/ui/button';
import { tint } from '@/lib/colors';
import { MODE_ICONS, offerIcon } from '@/lib/offer-icons';
import { dashboard, login, register } from '@/routes';
import { company as companyPage } from '@/routes/site';
import type { PublicPlan } from '@/types';
import type { BookingMode } from '@/types/offer';
import { t, lt } from '@/lib/i18n';

type CompanyCard = {
    name: string;
    slug: string;
    types: { name: string; icon: string | null; color: string | null }[];
};

// Štirje načini rezervacije, ki jih podjetje lahko izbere za svojo ponudbo
const MODES: {
    mode: BookingMode;
    title: string;
    text: string;
    example: string;
    color: string;
}[] = [
    {
        mode: 'timeslot',
        title: lt('Vnaprej določeni termini'),
        text: lt('Podjetje objavi termine, stranka izbere prostega.'),
        example: lt('Skupinska vadba, delavnice'),
        color: '#7c3aed',
    },
    {
        mode: 'service',
        title: lt('Storitve s trajanjem'),
        text: lt('Stranka izbere storitev, prost termin se izračuna sam.'),
        example: lt('Frizer, maser, posvet'),
        color: '#db2777',
    },
    {
        mode: 'nightly',
        title: lt('Nočitve'),
        text: lt('Rezervacija od prihoda do odhoda po nočeh.'),
        example: lt('Sobe, apartmaji'),
        color: '#0f766e',
    },
    {
        mode: 'hourly',
        title: lt('Najem po urah'),
        text: lt('Poljuben začetek in trajanje znotraj delovnega časa.'),
        example: lt('Igrišča, dvorane, vozila'),
        color: '#ea580c',
    },
];

const BENEFITS = [
    {
        icon: CalendarCheck,
        title: lt('Vse na enem mestu'),
        text: lt('Rezervacije pri vseh podjetjih vidite v enem pregledu.'),
    },
    {
        icon: Mail,
        title: lt('Brez klicev in sporočil'),
        text: lt('Prost termin izberete sami, ob katerem koli času.'),
    },
    {
        icon: ShieldCheck,
        title: lt('Varno'),
        text: lt('Prijava s ključem za dostop ali dvostopenjsko prijavo.'),
    },
];

export default function Welcome({
    companies,
    plans,
}: {
    companies: CompanyCard[];
    plans: PublicPlan[];
}) {
    const { auth } = usePage().props;
    const [billing, setBilling] = useState<Billing>('monthly');
    const hasYearly = plans.some((plan) => plan.price_yearly !== null);

    return (
        <>
            <Head title={t('Rezervacije terminov')} />

            <div className="min-h-svh bg-background">
                <PublicHeader />

                {/* Uvod */}
                <section className="relative overflow-hidden">
                    <AuroraBackground />

                    <div className="relative mx-auto grid max-w-6xl items-center gap-16 px-4 py-20 lg:grid-cols-[1fr_1.05fr] lg:py-28">
                        <div>
                            <span className="inline-flex items-center gap-2 rounded-full border bg-card/60 px-3 py-1 text-xs font-medium text-muted-foreground backdrop-blur">
                                <Sparkles className="size-3.5 text-amber-500" />
                                {t(
                                    'Rezervacijska platforma za podjetja in stranke',
                                )}
                            </span>
                            <h1 className="mt-6 text-4xl leading-tight font-semibold tracking-tight sm:text-5xl">
                                {t('Vsi vaši termini.')}
                                <br />
                                <span className="bg-gradient-to-r from-pink-600 via-violet-600 to-teal-600 bg-clip-text text-transparent">
                                    {t('Na enem mestu.')}
                                </span>
                            </h1>
                            <p className="mt-5 max-w-xl text-lg text-muted-foreground">
                                {t(
                                    'Frizer, vadba, apartma ali teniško igrišče — prost termin izberete sami, podjetje pa ima pregled nad vsemi rezervacijami.',
                                )}
                            </p>

                            <div className="mt-8 flex flex-wrap gap-3">
                                {auth.user ? (
                                    <Button
                                        asChild
                                        size="lg"
                                        className="group h-11"
                                    >
                                        <Link href={dashboard()}>
                                            {t('Nadzorna plošča')}
                                            <ArrowRight className="transition-transform group-hover:translate-x-0.5" />
                                        </Link>
                                    </Button>
                                ) : (
                                    <>
                                        <Button
                                            asChild
                                            size="lg"
                                            className="group h-11"
                                        >
                                            <Link href={register()}>
                                                {t('Ustvari račun')}
                                                <ArrowRight className="transition-transform group-hover:translate-x-0.5" />
                                            </Link>
                                        </Button>
                                        <Button
                                            asChild
                                            size="lg"
                                            variant="outline"
                                            className="h-11 bg-card/60 backdrop-blur"
                                        >
                                            <Link href={login()}>
                                                {t('Prijava')}
                                            </Link>
                                        </Button>
                                    </>
                                )}
                            </div>
                        </div>

                        <div className="relative hidden pr-6 pb-6 sm:block">
                            <WeekVisual />
                        </div>
                    </div>
                </section>

                {/* Načini rezervacije */}
                <section className="mx-auto max-w-6xl px-4 py-20">
                    <div className="max-w-2xl">
                        <h2 className="text-3xl font-semibold tracking-tight">
                            {t('Primerno za vsako vrsto ponudbe')}
                        </h2>
                        <p className="mt-3 text-muted-foreground">
                            {t(
                                'Vsako podjetje izbere način rezervacije, ki ustreza njegovi ponudbi.',
                            )}
                        </p>
                    </div>

                    <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        {MODES.map(({ mode, title, text, example, color }) => {
                            const Icon = MODE_ICONS[mode];

                            return (
                                <div
                                    key={mode}
                                    className="relative overflow-hidden rounded-2xl border bg-card p-6 shadow-sm transition-shadow hover:shadow-md"
                                >
                                    <div
                                        className="absolute inset-x-0 top-0 h-1"
                                        style={{ background: color }}
                                    />
                                    <span
                                        className="flex size-11 items-center justify-center rounded-xl"
                                        style={{
                                            background: tint(color, 14),
                                            color,
                                        }}
                                    >
                                        <Icon className="size-5" />
                                    </span>
                                    <h3 className="mt-4 font-semibold">
                                        {t(title)}
                                    </h3>
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        {t(text)}
                                    </p>
                                    <p
                                        className="mt-4 text-xs font-medium"
                                        style={{ color }}
                                    >
                                        {t(example)}
                                    </p>
                                </div>
                            );
                        })}
                    </div>
                </section>

                {/* Podjetja */}
                {companies.length > 0 && (
                    <section className="border-y bg-muted/30">
                        <div className="mx-auto max-w-6xl px-4 py-20">
                            <h2 className="text-3xl font-semibold tracking-tight">
                                {t('Rezervirajte pri teh podjetjih')}
                            </h2>
                            <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {companies.map((company) => (
                                    <Link
                                        key={company.slug}
                                        href={companyPage(company.slug)}
                                        className="group rounded-2xl border bg-card p-5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md"
                                    >
                                        <div className="flex items-center gap-3">
                                            <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                                <Building2 className="size-5" />
                                            </span>
                                            <span className="min-w-0 flex-1 truncate font-semibold">
                                                {company.name}
                                            </span>
                                            <ArrowRight className="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                                        </div>
                                        <div className="mt-4 flex flex-wrap gap-1.5">
                                            {company.types
                                                .slice(0, 4)
                                                .map((type) => {
                                                    const Icon = offerIcon(
                                                        type.icon,
                                                    );
                                                    const color =
                                                        type.color ??
                                                        'var(--primary)';

                                                    return (
                                                        <span
                                                            key={type.name}
                                                            className="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium"
                                                            style={{
                                                                background:
                                                                    tint(
                                                                        color,
                                                                        12,
                                                                    ),
                                                                color,
                                                            }}
                                                        >
                                                            <Icon className="size-3" />
                                                            {type.name}
                                                        </span>
                                                    );
                                                })}
                                            {company.types.length > 4 && (
                                                <span className="rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground">
                                                    +{company.types.length - 4}
                                                </span>
                                            )}
                                        </div>
                                    </Link>
                                ))}
                            </div>
                        </div>
                    </section>
                )}

                {/* Cenik za podjetja */}
                {plans.length > 0 && (
                    <section id="cenik" className="relative overflow-hidden">
                        <AuroraBackground
                            icons={false}
                            className="opacity-60"
                        />
                        <div className="relative mx-auto max-w-6xl px-4 py-20">
                            <div className="mx-auto max-w-2xl text-center">
                                <h2 className="text-3xl font-semibold tracking-tight">
                                    {t('Paketi za podjetja')}
                                </h2>
                                <p className="mt-3 text-muted-foreground">
                                    {t(
                                        'Za stranke je rezerviranje brezplačno. Podjetje izbere paket, ki ustreza njegovi velikosti.',
                                    )}
                                </p>

                                {hasYearly && (
                                    <div className="mt-6 inline-flex rounded-full border bg-card/70 p-1 text-sm backdrop-blur">
                                        {(['monthly', 'yearly'] as const).map(
                                            (value) => (
                                                <button
                                                    key={value}
                                                    type="button"
                                                    onClick={() =>
                                                        setBilling(value)
                                                    }
                                                    className={
                                                        billing === value
                                                            ? 'rounded-full bg-primary px-4 py-1.5 font-medium text-primary-foreground'
                                                            : 'rounded-full px-4 py-1.5 text-muted-foreground hover:text-foreground'
                                                    }
                                                >
                                                    {value === 'monthly'
                                                        ? t('Mesečno')
                                                        : t('Letno')}
                                                </button>
                                            ),
                                        )}
                                    </div>
                                )}
                            </div>

                            <div
                                className={`mx-auto mt-12 grid max-w-5xl gap-6 ${
                                    plans.length >= 3
                                        ? 'md:grid-cols-3'
                                        : plans.length === 2
                                          ? 'md:grid-cols-2'
                                          : 'max-w-sm'
                                }`}
                            >
                                {plans.map((plan) => (
                                    <PlanCard
                                        key={plan.key}
                                        plan={plan}
                                        billing={billing}
                                        className="bg-card/85 backdrop-blur"
                                        action={
                                            <Button
                                                asChild
                                                className="w-full"
                                                variant={
                                                    plan.is_featured
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                            >
                                                <Link
                                                    href={
                                                        auth.user
                                                            ? dashboard()
                                                            : register()
                                                    }
                                                >
                                                    {auth.user
                                                        ? t('Nadzorna plošča')
                                                        : t('Začnite zdaj')}
                                                </Link>
                                            </Button>
                                        }
                                    />
                                ))}
                            </div>
                        </div>
                    </section>
                )}

                {/* Prednosti */}
                <section className="mx-auto max-w-6xl px-4 py-20">
                    <div className="grid gap-8 md:grid-cols-3">
                        {BENEFITS.map(({ icon: Icon, title, text }) => (
                            <div key={title} className="flex gap-4">
                                <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary text-primary-foreground">
                                    <Icon className="size-5" />
                                </span>
                                <div>
                                    <h3 className="font-semibold">
                                        {t(title)}
                                    </h3>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {t(text)}
                                    </p>
                                </div>
                            </div>
                        ))}
                    </div>
                </section>

                <footer className="border-t">
                    <div className="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-6 text-sm text-muted-foreground sm:flex-row">
                        <span>
                            © {new Date().getFullYear()} {t('Moji termini')}
                        </span>
                        <span>moji-termini.si</span>
                    </div>
                </footer>
            </div>
        </>
    );
}

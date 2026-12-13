import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowDownRight,
    ArrowUpRight,
    Check,
} from 'lucide-react';
import type { ReactNode } from 'react';
import CompanyController from '@/actions/App/Http/Controllers/Platform/CompanyController';
import { ColumnChart } from '@/components/charts/column-chart';
import Heading from '@/components/heading';
import { formatDate } from '@/lib/dates';
import { formatPrice } from '@/lib/format';
import { intlLocale, t, lt } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index as auditIndex } from '@/routes/platform/audit';
import { index as companiesIndex } from '@/routes/platform/companies';
import { dashboard } from '@/routes/platform';
import { index as usersIndex } from '@/routes/platform/users';

type CompanyRef = { id: number; name: string };

type Props = {
    stats: {
        companies: number;
        companies_active: number;
        companies_new: number;
        users: number;
        users_new: number;
        users_new_previous: number;
        users_unverified: number;
        bookings_new: number;
        bookings_new_previous: number;
        bookings_upcoming: number;
        bookings_pending: number;
        mrr: number;
    };
    daily: { date: string; bookings: number; users: number }[];
    plans: { key: string; name: string; companies: number; mrr: number }[];
    topCompanies: { id: number; name: string; bookings: number }[];
    attention: {
        without_owner: { count: number; items: CompanyRef[] };
        without_offers: { count: number; items: CompanyRef[] };
        expired_invitations: number;
    };
    recent: {
        id: number;
        description: string;
        user_name: string | null;
        company: CompanyRef | null;
        created_at: string;
    }[];
};

const number = (value: number) => value.toLocaleString(intlLocale());

export default function PlatformDashboard({
    stats,
    daily,
    plans,
    topCompanies,
    attention,
    recent,
}: Props) {
    const dayLabel = (date: string) => formatDate(date, { year: undefined });

    return (
        <>
            <Head title={t('Pregled platforme')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('Pregled platforme')}
                    description={t(
                        'Ključne številke in gibanje zadnjih 30 dni.',
                    )}
                />

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatTile
                        label={t('Ocena mesečnega prihodka')}
                        value={formatPrice(stats.mrr)}
                        note={t('mesečne cene paketov aktivnih podjetij')}
                    />
                    <StatTile
                        label={t('Aktivna podjetja')}
                        value={number(stats.companies_active)}
                        note={t(':total skupaj · :new novih v 30 dneh', {
                            total: stats.companies,
                            new: stats.companies_new,
                        })}
                        href={companiesIndex().url}
                    />
                    <StatTile
                        label={t('Nove rezervacije (30 dni)')}
                        value={number(stats.bookings_new)}
                        delta={[
                            stats.bookings_new,
                            stats.bookings_new_previous,
                        ]}
                        note={t(
                            ':upcoming prihodnjih · :pending čaka na potrditev',
                            {
                                upcoming: stats.bookings_upcoming,
                                pending: stats.bookings_pending,
                            },
                        )}
                    />
                    <StatTile
                        label={t('Novi uporabniki (30 dni)')}
                        value={number(stats.users_new)}
                        delta={[stats.users_new, stats.users_new_previous]}
                        note={t(':total skupaj · :unverified nepotrjenih', {
                            total: stats.users,
                            unverified: stats.users_unverified,
                        })}
                        href={usersIndex().url}
                    />
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Panel title={t('Nove rezervacije po dnevih')}>
                        <ColumnChart
                            title={t('Nove rezervacije po dnevih')}
                            valueLabel={t('Rezervacije')}
                            data={daily.map((d) => ({
                                key: d.date,
                                label: dayLabel(d.date),
                                value: d.bookings,
                            }))}
                        />
                    </Panel>
                    <Panel title={t('Nove registracije po dnevih')}>
                        <ColumnChart
                            title={t('Nove registracije po dnevih')}
                            valueLabel={t('Registracije')}
                            data={daily.map((d) => ({
                                key: d.date,
                                label: dayLabel(d.date),
                                value: d.users,
                            }))}
                        />
                    </Panel>
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    <Panel title={t('Aktivna podjetja po paketih')}>
                        <BarList
                            items={plans.map((plan) => ({
                                key: plan.key,
                                label: plan.name,
                                value: plan.companies,
                                note: formatPrice(plan.mrr),
                            }))}
                            empty={t('Ni paketov.')}
                        />
                    </Panel>
                    <Panel title={t('Največ novih rezervacij (30 dni)')}>
                        <BarList
                            items={topCompanies.map((company) => ({
                                key: String(company.id),
                                label: company.name,
                                value: company.bookings,
                                href: CompanyController.edit(company.id).url,
                            }))}
                            empty={t('V zadnjih 30 dneh ni rezervacij.')}
                        />
                    </Panel>
                    <Panel title={t('Potrebuje pozornost')}>
                        <Attention attention={attention} />
                    </Panel>
                </div>

                <Panel
                    title={t('Zadnji dogodki')}
                    action={
                        <Link
                            href={auditIndex()}
                            className="text-sm text-muted-foreground hover:underline"
                        >
                            {t('Celoten dnevnik')}
                        </Link>
                    }
                >
                    {recent.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {t('Ni zapisov.')}
                        </p>
                    ) : (
                        <ol className="divide-y text-sm">
                            {recent.map((log) => (
                                <li
                                    key={log.id}
                                    className="flex flex-col gap-0.5 py-2 sm:flex-row sm:gap-4"
                                >
                                    <span className="w-32 shrink-0 text-xs text-muted-foreground">
                                        {formatDate(log.created_at)}{' '}
                                        {log.created_at.slice(11, 16)}
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        {log.company && (
                                            <Link
                                                href={CompanyController.edit(
                                                    log.company.id,
                                                )}
                                                className="mr-2 font-medium hover:underline"
                                            >
                                                {log.company.name}
                                            </Link>
                                        )}
                                        {log.description}
                                        <span className="ml-2 text-xs text-muted-foreground">
                                            {log.user_name ?? t('sistem')}
                                        </span>
                                    </span>
                                </li>
                            ))}
                        </ol>
                    )}
                </Panel>
            </div>
        </>
    );
}

function Panel({
    title,
    action,
    children,
}: {
    title: string;
    action?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section className="rounded-xl border p-4">
            <div className="mb-3 flex items-center justify-between gap-2">
                <h2 className="text-sm font-medium">{title}</h2>
                {action}
            </div>
            {children}
        </section>
    );
}

/**
 * Ploščica s številko; sprememba glede na prejšnjih 30 dni (rast je dobra).
 */
function StatTile({
    label,
    value,
    note,
    delta,
    href,
}: {
    label: string;
    value: string;
    note?: string;
    delta?: [number, number];
    href?: string;
}) {
    const change =
        delta && delta[1] > 0
            ? Math.round(((delta[0] - delta[1]) / delta[1]) * 100)
            : null;

    const body = (
        <>
            <div className="text-sm text-muted-foreground">{label}</div>
            <div className="mt-1 flex items-baseline gap-2">
                <span className="text-3xl font-semibold">{value}</span>
                {change !== null && (
                    <span
                        className={cn(
                            'inline-flex items-center text-xs font-medium',
                            change >= 0
                                ? 'text-emerald-700 dark:text-emerald-400'
                                : 'text-red-700 dark:text-red-400',
                        )}
                        title={t('glede na prejšnjih 30 dni')}
                    >
                        {change >= 0 ? (
                            <ArrowUpRight className="size-3.5" />
                        ) : (
                            <ArrowDownRight className="size-3.5" />
                        )}
                        {change >= 0 ? '+' : ''}
                        {change} %
                    </span>
                )}
            </div>
            {note && (
                <div className="mt-1 text-xs text-muted-foreground">{note}</div>
            )}
        </>
    );

    return href ? (
        <Link
            href={href}
            className="rounded-xl border p-4 transition-colors hover:bg-muted/50"
        >
            {body}
        </Link>
    ) : (
        <div className="rounded-xl border p-4">{body}</div>
    );
}

/**
 * Razvrščeni vodoravni stolpci: ime, stolpec in številka v vsaki vrstici.
 */
function BarList({
    items,
    empty,
}: {
    items: {
        key: string;
        label: string;
        value: number;
        note?: string;
        href?: string;
    }[];
    empty: string;
}) {
    if (items.length === 0) {
        return <p className="text-sm text-muted-foreground">{empty}</p>;
    }

    const max = Math.max(...items.map((item) => item.value), 1);

    return (
        <ul className="space-y-3">
            {items.map((item) => (
                <li key={item.key} className="text-sm">
                    <div className="flex items-baseline justify-between gap-2">
                        {item.href ? (
                            <Link
                                href={item.href}
                                className="truncate hover:underline"
                            >
                                {item.label}
                            </Link>
                        ) : (
                            <span className="truncate">{item.label}</span>
                        )}
                        <span className="shrink-0 text-muted-foreground tabular-nums">
                            {item.note && (
                                <span className="mr-2 text-xs">
                                    {item.note}
                                </span>
                            )}
                            <span className="font-medium text-foreground">
                                {item.value}
                            </span>
                        </span>
                    </div>
                    <div className="mt-1 h-2 rounded-full bg-muted">
                        <div
                            className="h-2 rounded-full"
                            style={{
                                width: `${(item.value / max) * 100}%`,
                                background: 'var(--viz-series)',
                            }}
                        />
                    </div>
                </li>
            ))}
        </ul>
    );
}

function Attention({ attention }: { attention: Props['attention'] }) {
    const rows = [
        {
            key: 'owner',
            label: t('Aktivna podjetja brez lastnika'),
            ...attention.without_owner,
            href: companiesIndex({
                query: { owner: 'without', status: 'active' },
            }).url,
        },
        {
            key: 'offers',
            label: t('Aktivna podjetja brez aktivne ponudbe'),
            ...attention.without_offers,
            href: null,
        },
    ];
    const allClear =
        rows.every((row) => row.count === 0) &&
        attention.expired_invitations === 0;

    if (allClear) {
        return (
            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                <Check className="size-4" />
                {t('Vse je v redu.')}
            </p>
        );
    }

    return (
        <ul className="space-y-3 text-sm">
            {rows
                .filter((row) => row.count > 0)
                .map((row) => (
                    <li key={row.key}>
                        <div className="flex items-center gap-2 font-medium">
                            <AlertTriangle className="size-4 text-amber-600 dark:text-amber-400" />
                            {row.href ? (
                                <Link
                                    href={row.href}
                                    className="hover:underline"
                                >
                                    {row.label}: {row.count}
                                </Link>
                            ) : (
                                <span>
                                    {row.label}: {row.count}
                                </span>
                            )}
                        </div>
                        <ul className="mt-1 ml-6 space-y-0.5 text-muted-foreground">
                            {row.items.map((company) => (
                                <li key={company.id}>
                                    <Link
                                        href={CompanyController.edit(
                                            company.id,
                                        )}
                                        className="hover:underline"
                                    >
                                        {company.name}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </li>
                ))}
            {attention.expired_invitations > 0 && (
                <li className="flex items-center gap-2 font-medium">
                    <AlertTriangle className="size-4 text-amber-600 dark:text-amber-400" />
                    {t('Potekla vabila, ki niso sprejeta: :count', {
                        count: attention.expired_invitations,
                    })}
                </li>
            )}
        </ul>
    );
}

PlatformDashboard.layout = {
    breadcrumbs: [{ title: lt('Pregled platforme'), href: dashboard() }],
};

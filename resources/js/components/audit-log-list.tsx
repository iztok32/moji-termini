import { Link, router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Pagination } from '@/components/pagination';
import type { Paginated } from '@/components/pagination';
import { selectClass } from '@/components/offer/form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/format';
import { plural } from '@/lib/dates';
import { t, lt } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type PermissionChange = { added: string[]; removed: string[] };
type ValueChange = [unknown, unknown];

export type AuditLogEntry = {
    id: number;
    action: string;
    description: string;
    changes: Record<string, ValueChange | PermissionChange> | null;
    user_name: string | null;
    company: { id: number; name: string } | null;
    ip: string | null;
    created_at: string;
};

type Filters = {
    q: string;
    group: string;
    from: string;
    to: string;
    /** Samo platforma: id podjetja ali 'none' (dogodki brez podjetja) */
    company?: string;
};

export type AuditLogProps = {
    logs: Paginated<AuditLogEntry>;
    filters: Filters;
    groups: { value: string; label: string }[];
};

const fieldLabels: Record<string, string> = {
    name: lt('Ime'),
    description: lt('Opis'),
    slug: lt('Naslov'),
    plan: lt('Paket'),
    is_active: lt('Aktivno'),
    role: lt('Vloga'),
    permissions: lt('Pravice'),
};

const valueLabels: Record<string, string> = {
    plan: lt('po paketu'),
    on: lt('vklopljen'),
    off: lt('izklopljen'),
    basic: lt('Osnovni'),
    pro: lt('Pro'),
    business: lt('Poslovni'),
};

function formatValue(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    if (typeof value === 'boolean') {
        return value ? t('da') : t('ne');
    }

    if (typeof value === 'string' || typeof value === 'number') {
        const label = valueLabels[String(value)];

        return label ? t(label) : String(value);
    }

    return JSON.stringify(value);
}

function Changes({ changes }: { changes: AuditLogEntry['changes'] }) {
    if (!changes) {
        return null;
    }

    return (
        <ul className="mt-1 space-y-0.5 text-xs text-muted-foreground">
            {Object.entries(changes).map(([key, change]) => {
                const label = fieldLabels[key] ? t(fieldLabels[key]) : key;

                if (!Array.isArray(change)) {
                    return (
                        <li key={key}>
                            {label}:{' '}
                            {change.added.map((p) => (
                                <span
                                    key={`+${p}`}
                                    className="mr-2 text-green-700 dark:text-green-400"
                                >
                                    +{p}
                                </span>
                            ))}
                            {change.removed.map((p) => (
                                <span
                                    key={`-${p}`}
                                    className="mr-2 text-red-700 dark:text-red-400"
                                >
                                    −{p}
                                </span>
                            ))}
                        </li>
                    );
                }

                return (
                    <li key={key}>
                        {label}: {formatValue(change[0])} →{' '}
                        {formatValue(change[1])}
                    </li>
                );
            })}
        </ul>
    );
}

/**
 * Seznam zapisov dnevnika s filtri (iskanje, vrsta dogodka, obdobje, na platformi podjetje) in listanjem.
 */
export function AuditLogList({
    logs,
    filters,
    groups,
    url,
    companies,
    companyLink,
}: AuditLogProps & {
    url: string;
    /** Izbira podjetja (samo na platformi) */
    companies?: { value: string; label: string }[];
    /** Povezava na podjetje pri zapisu (samo na platformi) */
    companyLink?: (companyId: number) => string;
}) {
    const [values, setValues] = useState<Filters>({
        q: filters.q,
        group: filters.group,
        from: filters.from,
        to: filters.to,
        company: filters.company ?? '',
    });

    const apply = (next: Filters) =>
        router.get(
            url,
            Object.fromEntries(
                Object.entries(next).filter(([, v]) => v !== '' && v != null),
            ),
            { preserveState: true, preserveScroll: true },
        );

    const change = (key: keyof Filters, value: string) => {
        const next = { ...values, [key]: value };
        setValues(next);

        if (key !== 'q') {
            apply(next);
        }
    };

    const empty: Filters = { q: '', group: '', from: '', to: '', company: '' };
    const filtered = Object.values(values).some((v) => v !== '' && v != null);

    return (
        <div className="space-y-4">
            <form
                onSubmit={(e: FormEvent) => {
                    e.preventDefault();
                    apply(values);
                }}
                className="flex flex-wrap items-end gap-2"
            >
                <div className="relative min-w-56 flex-1">
                    <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                    <Input
                        type="search"
                        className="pl-9"
                        placeholder={t('Opis ali oseba')}
                        value={values.q}
                        onChange={(e) => change('q', e.target.value)}
                    />
                </div>
                {companies && (
                    <select
                        className={cn(selectClass, 'w-auto max-w-64')}
                        value={values.company}
                        onChange={(e) => change('company', e.target.value)}
                        aria-label={t('Podjetje')}
                    >
                        <option value="">
                            {t('Vsa podjetja in platforma')}
                        </option>
                        <option value="none">
                            {t('Samo platforma (brez podjetja)')}
                        </option>
                        {companies.map((c) => (
                            <option key={c.value} value={c.value}>
                                {c.label}
                            </option>
                        ))}
                    </select>
                )}
                <select
                    className={cn(selectClass, 'w-auto')}
                    value={values.group}
                    onChange={(e) => change('group', e.target.value)}
                    aria-label={t('Vrsta dogodka')}
                >
                    <option value="">{t('Vsi dogodki')}</option>
                    {groups.map((group) => (
                        <option key={group.value} value={group.value}>
                            {group.label}
                        </option>
                    ))}
                </select>
                <div className="flex items-center gap-1 text-sm text-muted-foreground">
                    <Input
                        type="date"
                        className="w-auto"
                        value={values.from}
                        max={values.to || undefined}
                        onChange={(e) => change('from', e.target.value)}
                        aria-label={t('Od')}
                    />
                    –
                    <Input
                        type="date"
                        className="w-auto"
                        value={values.to}
                        min={values.from || undefined}
                        onChange={(e) => change('to', e.target.value)}
                        aria-label={t('Do')}
                    />
                </div>
                <Button type="submit" variant="secondary">
                    {t('Išči')}
                </Button>
                {filtered && (
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => {
                            setValues(empty);
                            apply(empty);
                        }}
                    >
                        <X />
                        {t('Počisti')}
                    </Button>
                )}
            </form>

            <p className="-mt-1 text-sm text-muted-foreground">
                {plural(logs.total, 'zapis|zapisa|zapisi|zapisov')}
            </p>

            {logs.data.length === 0 ? (
                <p className="py-6 text-center text-sm text-muted-foreground">
                    {t('Ni zapisov.')}
                </p>
            ) : (
                <ol className="divide-y rounded-lg border">
                    {logs.data.map((log) => (
                        <li
                            key={log.id}
                            className="flex flex-col gap-1 p-3 sm:flex-row sm:gap-4"
                        >
                            <div className="w-36 shrink-0 text-xs text-muted-foreground">
                                {formatDate(log.created_at)}{' '}
                                {log.created_at.slice(11, 16)}
                                <div>{log.user_name ?? t('sistem')}</div>
                            </div>
                            <div className="min-w-0 flex-1 text-sm">
                                {log.company && companyLink && (
                                    <Link
                                        href={companyLink(log.company.id)}
                                        className="mr-2 font-medium hover:underline"
                                    >
                                        {log.company.name}
                                    </Link>
                                )}
                                {log.description}
                                <Changes changes={log.changes} />
                            </div>
                        </li>
                    ))}
                </ol>
            )}

            <Pagination page={logs} />
        </div>
    );
}

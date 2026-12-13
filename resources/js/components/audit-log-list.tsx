import { Link, router } from '@inertiajs/react';
import { Pagination } from '@/components/pagination';
import type { Paginated } from '@/components/pagination';
import { SearchForm } from '@/components/search-form';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatDate } from '@/lib/format';
import { t, lt } from '@/lib/i18n';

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

export type AuditLogProps = {
    logs: Paginated<AuditLogEntry>;
    filters: { q: string; group: string };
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
 * Seznam zapisov dnevnika z iskanjem, filtrom po vrsti in listanjem.
 */
export function AuditLogList({
    logs,
    filters,
    groups,
    url,
    companyLink,
}: AuditLogProps & {
    url: string;
    /** Povezava na podjetje pri zapisu (samo na platformi) */
    companyLink?: (companyId: number) => string;
}) {
    const setGroup = (group: string) =>
        router.get(
            url,
            {
                ...(filters.q ? { q: filters.q } : {}),
                ...(group !== 'all' ? { group } : {}),
            },
            { preserveState: true, replace: true },
        );

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap gap-3">
                <SearchForm
                    url={url}
                    value={filters.q}
                    placeholder={t('Opis ali oseba')}
                />
                <Select value={filters.group || 'all'} onValueChange={setGroup}>
                    <SelectTrigger className="w-48">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('Vsi dogodki')}</SelectItem>
                        {groups.map((group) => (
                            <SelectItem key={group.value} value={group.value}>
                                {group.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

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
                                <div>{log.user_name ?? 'sistem'}</div>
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

import { Link } from '@inertiajs/react';
import { CalendarCheck } from 'lucide-react';
import type { AgendaData } from '@/components/dashboard/types';
import WidgetCard, { WidgetEmpty } from '@/components/dashboard/widget-card';
import { formatLongDate, formatTime, plural } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { calendar, show } from '@/routes/company/bookings';

/** Storitve: urnik dneva po izvajalcih (stolpec za vsakega). */
export default function AgendaWidget({ data }: { data: AgendaData }) {
    const columns = data.columns.filter(
        (c) => c.items.length > 0 || data.columns.length <= 4,
    );

    return (
        <WidgetCard
            title={data.is_today ? t('Današnji urnik') : t('Naslednji urnik')}
            icon={CalendarCheck}
            description={`${formatLongDate(data.date)} · ${plural(data.total, 'rezervacija|rezervaciji|rezervacije|rezervacij')}`}
            action={{
                label: t('Koledar'),
                href: calendar({ query: { view: 'day', date: data.date } }).url,
            }}
        >
            {data.total === 0 ? (
                <WidgetEmpty>
                    {t('V naslednjih dveh tednih ni rezervacij.')}
                </WidgetEmpty>
            ) : (
                <div>
                    {/* Stolpci izvajalcev se pri ozkem zaslonu prelomijo v nove vrstice */}
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-x-3 gap-y-5">
                        {columns.map((column) => (
                            <div key={column.id ?? 'none'} className="min-w-0">
                                <div className="mb-2 flex items-center gap-2 text-sm font-medium">
                                    <span
                                        className="size-2.5 shrink-0 rounded-full border"
                                        style={{
                                            background:
                                                column.color ?? undefined,
                                        }}
                                    />
                                    <span className="truncate">
                                        {column.name}
                                    </span>
                                    <span className="text-xs font-normal text-muted-foreground">
                                        {column.items.length}
                                    </span>
                                </div>
                                {column.items.length === 0 ? (
                                    <p className="rounded-md border border-dashed p-3 text-center text-xs text-muted-foreground">
                                        {t('Prosto')}
                                    </p>
                                ) : (
                                    <ul className="space-y-1.5">
                                        {column.items.map((item) => {
                                            const past =
                                                data.is_today &&
                                                item.ends_at <= data.now;
                                            const current =
                                                data.is_today &&
                                                item.starts_at <= data.now &&
                                                item.ends_at > data.now;

                                            return (
                                                <li key={item.id}>
                                                    <Link
                                                        href={show(
                                                            item.reference,
                                                        )}
                                                        className={cn(
                                                            'block rounded-md border-l-4 bg-muted/50 px-2.5 py-1.5 text-sm transition hover:bg-accent',
                                                            past &&
                                                                'opacity-50',
                                                            current &&
                                                                'bg-primary/10 ring-1 ring-primary/40',
                                                            item.status ===
                                                                'pending' &&
                                                                'border-dashed',
                                                        )}
                                                        style={{
                                                            borderLeftColor:
                                                                column.color ??
                                                                undefined,
                                                        }}
                                                    >
                                                        <span className="flex justify-between gap-2 text-xs text-muted-foreground tabular-nums">
                                                            {formatTime(
                                                                item.starts_at,
                                                            )}
                                                            –
                                                            {formatTime(
                                                                item.ends_at,
                                                            )}
                                                            {item.status ===
                                                                'pending' && (
                                                                <span className="text-amber-600 dark:text-amber-400">
                                                                    {
                                                                        item.status_label
                                                                    }
                                                                </span>
                                                            )}
                                                        </span>
                                                        <span className="block truncate font-medium">
                                                            {item.customer_name}
                                                        </span>
                                                        {item.service && (
                                                            <span className="block truncate text-xs text-muted-foreground">
                                                                {item.service}
                                                            </span>
                                                        )}
                                                    </Link>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                )}
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </WidgetCard>
    );
}

import { Link } from '@inertiajs/react';
import { Grid3x3 } from 'lucide-react';
import type { HourlyData } from '@/components/dashboard/types';
import WidgetCard from '@/components/dashboard/widget-card';
import { formatDate, plural } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { calendar } from '@/routes/company/bookings';

/** Urni najem: toplotna karta zasedenosti po urah za 7 dni. */
export default function HourlyWidget({ data }: { data: HourlyData }) {
    const hours = data.days[0]?.cells.length ?? 0;

    return (
        <WidgetCard
            title={t('Zasedenost po urah')}
            icon={Grid3x3}
            description={
                data.average !== null
                    ? t('Naslednjih 7 dni · povprečno :percent % zasedeno', {
                          percent: Math.round(data.average * 100),
                      })
                    : t('Naslednjih 7 dni')
            }
            action={{ label: t('Koledar'), href: calendar().url }}
        >
            <div className="overflow-x-auto">
                <table className="w-full min-w-[520px] table-fixed border-separate border-spacing-0.5 text-xs">
                    <colgroup>
                        <col className="w-24" />
                        {Array.from({ length: hours }, (_, i) => (
                            <col key={i} />
                        ))}
                    </colgroup>
                    <thead>
                        <tr>
                            <th />
                            {Array.from({ length: hours }, (_, i) => (
                                <th
                                    key={i}
                                    className="font-normal text-muted-foreground tabular-nums"
                                >
                                    {data.first_hour + i}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {data.days.map((day, di) => (
                            <tr key={day.date}>
                                <th className="pr-2 text-left font-medium whitespace-nowrap">
                                    <Link
                                        href={
                                            calendar({
                                                query: {
                                                    view: 'day',
                                                    date: day.date,
                                                },
                                            }).url
                                        }
                                        className="hover:underline"
                                    >
                                        {di === 0
                                            ? t('Danes')
                                            : formatDate(day.date, {
                                                  weekday: 'short',
                                                  year: undefined,
                                              })}
                                    </Link>
                                </th>
                                {day.cells.map((value, hi) => (
                                    <td
                                        key={hi}
                                        title={
                                            value === null
                                                ? t('Zaprto')
                                                : `${data.first_hour + hi}:00 · ${Math.round(value * 100)} %`
                                        }
                                        className="h-7 rounded-sm"
                                        style={
                                            value === null
                                                ? {
                                                      background:
                                                          'repeating-linear-gradient(135deg, transparent 0 3px, var(--border) 3px 4px)',
                                                  }
                                                : {
                                                      background:
                                                          value === 0
                                                              ? 'var(--muted)'
                                                              : `color-mix(in oklab, var(--primary) ${Math.round(15 + value * 85)}%, transparent)`,
                                                  }
                                        }
                                    />
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <p className="mt-2 flex flex-wrap items-center gap-3 text-[11px] text-muted-foreground">
                <span className="inline-flex items-center gap-1">
                    <span className="size-2.5 rounded-sm bg-muted" />
                    {t('prosto')}
                </span>
                <span className="inline-flex items-center gap-1">
                    <span
                        className="size-2.5 rounded-sm"
                        style={{
                            background:
                                'color-mix(in oklab, var(--primary) 50%, transparent)',
                        }}
                    />
                    {t('delno')}
                </span>
                <span className="inline-flex items-center gap-1">
                    <span className="size-2.5 rounded-sm bg-primary" />
                    {t('polno')}
                </span>
                <span>{plural(data.resources, 'vir|vira|viri|virov')}</span>
            </p>
        </WidgetCard>
    );
}

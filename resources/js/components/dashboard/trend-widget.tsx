import { TrendingUp } from 'lucide-react';
import { ColumnChart } from '@/components/charts/column-chart';
import type { TrendData } from '@/components/dashboard/types';
import WidgetCard from '@/components/dashboard/widget-card';
import { formatDate } from '@/lib/dates';
import { t } from '@/lib/i18n';

/** Nove rezervacije po tednih (12 tednov). */
export default function TrendWidget({ data }: { data: TrendData }) {
    return (
        <WidgetCard
            title={t('Nove rezervacije po tednih')}
            icon={TrendingUp}
            description={t('Zadnjih 12 tednov · skupaj :total', {
                total: data.total,
            })}
        >
            <ColumnChart
                title={t('Nove rezervacije po tednih')}
                valueLabel={t('Rezervacije')}
                labelEvery={3}
                data={data.weeks.map((w) => ({
                    key: w.week,
                    label: formatDate(w.week, { year: undefined }),
                    value: w.count,
                }))}
            />
        </WidgetCard>
    );
}

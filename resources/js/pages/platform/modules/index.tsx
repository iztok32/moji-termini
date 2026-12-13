import { Head } from '@inertiajs/react';
import { Check } from 'lucide-react';
import Heading from '@/components/heading';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index as modulesIndex } from '@/routes/platform/modules';
import type { PlanOption } from '@/types';
import { t, lt } from '@/lib/i18n';
import { plural } from '@/lib/dates';

type Props = {
    plans: PlanOption[];
    companies_per_plan: Record<string, number>;
    modules: {
        key: string;
        label: string;
        plans: string[];
        permissions: { key: string; label: string }[];
    }[];
};

export default function Modules({ plans, companies_per_plan, modules }: Props) {
    return (
        <>
            <Head title={t('Moduli')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('Moduli')}
                    description={t(
                        'Moduli in pravice so določeni v kodi (config/modules.php). Katere module vsebuje paket, nastavite pri paketu; posameznemu podjetju jih lahko vklopite ali izklopite pri podjetju.',
                    )}
                />

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('Modul')}</TableHead>
                            {plans.map((plan) => (
                                <TableHead
                                    key={plan.value}
                                    className="text-center"
                                >
                                    {plan.label}
                                    <div className="text-xs font-normal text-muted-foreground">
                                        {plural(
                                            companies_per_plan[plan.value] ?? 0,
                                            'podjetje|podjetji|podjetja|podjetij',
                                        )}
                                    </div>
                                </TableHead>
                            ))}
                            <TableHead>{t('Pravice')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {modules.map((module) => (
                            <TableRow key={module.key}>
                                <TableCell>
                                    <div className="font-medium">
                                        {module.label}
                                    </div>
                                    <div className="font-mono text-xs text-muted-foreground">
                                        {module.key}
                                    </div>
                                </TableCell>
                                {plans.map((plan) => (
                                    <TableCell
                                        key={plan.value}
                                        className="text-center"
                                    >
                                        {module.plans.includes(plan.value) && (
                                            <Check className="mx-auto size-4" />
                                        )}
                                    </TableCell>
                                ))}
                                <TableCell className="text-sm whitespace-normal text-muted-foreground">
                                    {module.permissions
                                        .map((p) => p.label)
                                        .join(', ')}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </>
    );
}

Modules.layout = {
    breadcrumbs: [{ title: lt('Moduli'), href: modulesIndex() }],
};

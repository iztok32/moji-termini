import { Head } from '@inertiajs/react';
import CompanyController from '@/actions/App/Http/Controllers/Platform/CompanyController';
import { AuditLogList } from '@/components/audit-log-list';
import type { AuditLogProps } from '@/components/audit-log-list';
import Heading from '@/components/heading';
import { index as auditIndex } from '@/routes/platform/audit';
import { t, lt } from '@/lib/i18n';

type Props = AuditLogProps & {
    company: { id: number; name: string } | null;
    companies: { value: string; label: string }[];
};

export default function PlatformAudit({ company, companies, ...props }: Props) {
    return (
        <>
            <Head title={t('Dnevnik sprememb')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={
                        company
                            ? t('Dnevnik sprememb – :name', {
                                  name: company.name,
                              })
                            : t('Dnevnik sprememb')
                    }
                    description={t(
                        'Spremembe vlog, pravic, zaposlenih, podjetij in superadminov na celotni platformi.',
                    )}
                />
                <AuditLogList
                    // ob menjavi podjetja v naslovu se filtri nastavijo na novo
                    key={company?.id ?? 'all'}
                    {...props}
                    url={auditIndex().url}
                    companies={companies}
                    companyLink={(id) => CompanyController.edit(id).url}
                />
            </div>
        </>
    );
}

PlatformAudit.layout = {
    breadcrumbs: [{ title: lt('Dnevnik sprememb'), href: auditIndex() }],
};

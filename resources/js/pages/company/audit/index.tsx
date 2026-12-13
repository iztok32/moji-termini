import { Head } from '@inertiajs/react';
import { AuditLogList } from '@/components/audit-log-list';
import type { AuditLogProps } from '@/components/audit-log-list';
import Heading from '@/components/heading';
import { index as auditIndex } from '@/routes/company/audit';
import { t, lt } from '@/lib/i18n';

export default function CompanyAudit(props: AuditLogProps) {
    return (
        <>
            <Head title={t('Dnevnik sprememb')} />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={t('Dnevnik sprememb')}
                    description={t(
                        'Kdo je spremenil vloge, pravice, zaposlene in nastavitve podjetja.',
                    )}
                />
                <AuditLogList {...props} url={auditIndex().url} />
            </div>
        </>
    );
}

CompanyAudit.layout = {
    breadcrumbs: [{ title: lt('Dnevnik sprememb'), href: auditIndex() }],
};

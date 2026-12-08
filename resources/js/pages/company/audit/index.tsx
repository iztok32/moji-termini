import { Head } from '@inertiajs/react';
import { AuditLogList } from '@/components/audit-log-list';
import type { AuditLogProps } from '@/components/audit-log-list';
import Heading from '@/components/heading';
import { index as auditIndex } from '@/routes/company/audit';

export default function CompanyAudit(props: AuditLogProps) {
    return (
        <>
            <Head title="Dnevnik sprememb" />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title="Dnevnik sprememb"
                    description="Kdo je spremenil vloge, pravice, zaposlene in nastavitve podjetja."
                />
                <AuditLogList {...props} url={auditIndex().url} />
            </div>
        </>
    );
}

CompanyAudit.layout = {
    breadcrumbs: [{ title: 'Dnevnik sprememb', href: auditIndex() }],
};

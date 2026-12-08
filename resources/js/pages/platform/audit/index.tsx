import { Head, Link } from '@inertiajs/react';
import CompanyController from '@/actions/App/Http/Controllers/Platform/CompanyController';
import { AuditLogList } from '@/components/audit-log-list';
import type { AuditLogProps } from '@/components/audit-log-list';
import Heading from '@/components/heading';
import { index as auditIndex } from '@/routes/platform/audit';

type Props = AuditLogProps & {
    company: { id: number; name: string } | null;
};

export default function PlatformAudit({ company, ...props }: Props) {
    const url = auditIndex(
        company ? { query: { company: company.id } } : undefined,
    ).url;

    return (
        <>
            <Head title="Dnevnik sprememb" />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={
                        company
                            ? `Dnevnik sprememb – ${company.name}`
                            : 'Dnevnik sprememb'
                    }
                    description="Spremembe vlog, pravic, zaposlenih, podjetij in superadminov na celotni platformi."
                />
                {company && (
                    <Link
                        href={auditIndex()}
                        className="text-sm hover:underline"
                    >
                        ← Vsa podjetja
                    </Link>
                )}
                <AuditLogList
                    {...props}
                    url={url}
                    companyLink={(id) => CompanyController.edit(id).url}
                />
            </div>
        </>
    );
}

PlatformAudit.layout = {
    breadcrumbs: [{ title: 'Dnevnik sprememb', href: auditIndex() }],
};

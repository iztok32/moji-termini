import { Eye } from 'lucide-react';
import { useState } from 'react';
import ImpersonationController from '@/actions/App/Http/Controllers/ImpersonationController';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import { impersonate } from '@/lib/impersonate';
import { t } from '@/lib/i18n';

type Targets = {
    company_active: boolean;
    roles: {
        role: string;
        members: { id: number; name: string; email: string }[];
    }[];
};

/**
 * Prevzem pogleda v podjetju: meni aktivnih članov po vlogah (lastnik, upravitelj, zaposleni …).
 * Člani se naložijo ob prvem odprtju menija.
 */
export default function CompanyImpersonateMenu({
    companyId,
    companyName,
    withLabel = false,
}: {
    companyId: number;
    companyName: string;
    withLabel?: boolean;
}) {
    const [targets, setTargets] = useState<Targets | null>(null);
    const [failed, setFailed] = useState(false);

    const load = (open: boolean) => {
        if (!open || targets) {
            return;
        }

        setFailed(false);
        fetch(ImpersonationController.targets(companyId).url, {
            headers: { Accept: 'application/json' },
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(String(response.status));
                }

                return response.json() as Promise<Targets>;
            })
            .then(setTargets)
            .catch(() => setFailed(true));
    };

    return (
        <DropdownMenu onOpenChange={load}>
            <DropdownMenuTrigger asChild>
                {withLabel ? (
                    <Button variant="outline">
                        <Eye />
                        {t('Prevzemi pogled')}
                    </Button>
                ) : (
                    <Button
                        variant="ghost"
                        size="icon"
                        title={t('Prevzemi pogled')}
                        aria-label={t('Prevzemi pogled v podjetju :name', {
                            name: companyName,
                        })}
                    >
                        <Eye />
                    </Button>
                )}
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="max-h-96 w-72 overflow-y-auto"
            >
                {failed ? (
                    <p className="px-2 py-1.5 text-sm text-destructive">
                        {t('Članov ni bilo mogoče naložiti.')}
                    </p>
                ) : targets === null ? (
                    <div className="flex justify-center p-3">
                        <Spinner />
                    </div>
                ) : targets.roles.length === 0 ? (
                    <p className="px-2 py-1.5 text-sm text-muted-foreground">
                        {t('Podjetje nima aktivnih članov.')}
                    </p>
                ) : (
                    <>
                        {!targets.company_active && (
                            <p className="px-2 py-1.5 text-xs text-amber-700 dark:text-amber-300">
                                {t(
                                    'Podjetje ni aktivno, zato ga člani ne vidijo.',
                                )}
                            </p>
                        )}
                        {targets.roles.map((group, index) => (
                            <DropdownMenuGroup key={group.role}>
                                {index > 0 && <DropdownMenuSeparator />}
                                <DropdownMenuLabel className="text-xs text-muted-foreground">
                                    {group.role}
                                </DropdownMenuLabel>
                                {group.members.map((member) => (
                                    <DropdownMenuItem
                                        key={member.id}
                                        onSelect={() =>
                                            impersonate({
                                                ...member,
                                                role: group.role,
                                                company: {
                                                    id: companyId,
                                                    name: companyName,
                                                },
                                            })
                                        }
                                        className="flex-col items-start gap-0"
                                    >
                                        <span>{member.name}</span>
                                        <span className="text-xs text-muted-foreground">
                                            {member.email}
                                        </span>
                                    </DropdownMenuItem>
                                ))}
                            </DropdownMenuGroup>
                        ))}
                    </>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

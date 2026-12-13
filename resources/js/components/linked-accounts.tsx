import { router } from '@inertiajs/react';
import { Check } from 'lucide-react';
import Heading from '@/components/heading';
import { ProviderIcon } from '@/components/public/social-login';
import { Button } from '@/components/ui/button';
import { destroy, redirect } from '@/routes/social';
import { t } from '@/lib/i18n';

export type LinkedAccount = {
    provider: string;
    label: string;
    email: string | null;
    connected: boolean;
};

/** Povezani računi pri ponudnikih prijave: poveži ali prekini povezavo. */
export default function LinkedAccounts({
    accounts,
}: {
    accounts: LinkedAccount[];
}) {
    if (accounts.length === 0) {
        return null;
    }

    const disconnect = (account: LinkedAccount) => {
        if (
            confirm(
                t('Prekinem povezavo z računom :provider?', {
                    provider: account.label,
                }),
            )
        ) {
            router.delete(destroy.url(account.provider), {
                preserveScroll: true,
            });
        }
    };

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title={t('Povezani računi')}
                description={t(
                    'Prijavite se lahko tudi s temi računi, brez gesla.',
                )}
            />

            <ul className="divide-y rounded-lg border">
                {accounts.map((account) => (
                    <li
                        key={account.provider}
                        className="flex items-center gap-3 p-3"
                    >
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-full border bg-background">
                            <ProviderIcon provider={account.provider} />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-sm font-medium">
                                {account.label}
                            </p>
                            <p className="flex items-center gap-1 truncate text-xs text-muted-foreground">
                                {account.connected ? (
                                    <>
                                        <Check className="size-3.5 text-emerald-600" />
                                        {account.email ?? t('Povezan')}
                                    </>
                                ) : (
                                    t('Ni povezan')
                                )}
                            </p>
                        </div>
                        {account.connected ? (
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => disconnect(account)}
                            >
                                {t('Prekini povezavo')}
                            </Button>
                        ) : (
                            <Button variant="outline" size="sm" asChild>
                                <a href={redirect.url(account.provider)}>
                                    {t('Poveži')}
                                </a>
                            </Button>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}

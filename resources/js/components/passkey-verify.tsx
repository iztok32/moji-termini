import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { KeyRound } from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { OrSeparator } from '@/components/public/social-login';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';

type Props = {
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    label?: string;
    loadingLabel?: string;
    separator?: string;
    /** Drugi načini prijave nad gumbom za ključ (npr. Google) */
    before?: ReactNode;
};

export default function PasskeyVerify({
    routes,
    label,
    loadingLabel,
    separator,
    before,
}: Props = {}) {
    const { verify, isLoading, error, isSupported } = usePasskeyVerify({
        ...(routes && {
            routes: {
                options: routes.options.url,
                submit: routes.submit.url,
            },
        }),
        onSuccess: (response) => {
            router.visit(response.redirect ?? '/dashboard');
        },
    });

    if (!isSupported) {
        return before ? (
            <>
                {before}
                <OrSeparator>{separator ?? t('ali z e-pošto')}</OrSeparator>
            </>
        ) : null;
    }

    return (
        <>
            {before && <div className="mb-2">{before}</div>}
            <div className="grid gap-2">
                <Button
                    type="button"
                    variant="outline"
                    className="w-full"
                    onClick={verify}
                    disabled={isLoading}
                >
                    {isLoading ? <Spinner /> : <KeyRound className="h-4 w-4" />}
                    {isLoading
                        ? (loadingLabel ?? t('Preverjanje …'))
                        : (label ?? t('Prijava s ključem za dostop'))}
                </Button>
                {error && (
                    <InputError message={error} className="text-center" />
                )}
            </div>

            <OrSeparator>{separator ?? t('ali z e-pošto')}</OrSeparator>
        </>
    );
}

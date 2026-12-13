import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { redirect } from '@/routes/social';
import { lt, t } from '@/lib/i18n';

export type SocialProvider = { key: string; label: string };

const LABELS: Record<string, string> = {
    google: lt('Nadaljuj z Googlom'),
    facebook: lt('Nadaljuj s Facebookom'),
};

/** Gumbi za prijavo oz. registracijo z enotnim računom (samo ponudniki z vpisanimi ključi). */
export default function SocialLogin({ separator }: { separator?: string }) {
    const { socialProviders, errors } = usePage<{
        socialProviders: SocialProvider[];
        errors: Record<string, string>;
    }>().props;

    if (socialProviders.length === 0) {
        return null;
    }

    return (
        <>
            <div className="grid gap-2">
                {socialProviders.map((provider) => (
                    <Button
                        key={provider.key}
                        variant="outline"
                        className="w-full"
                        asChild
                    >
                        {/* Polna navigacija: ponudnik je na drugem naslovu */}
                        <a href={redirect.url(provider.key)}>
                            <ProviderIcon provider={provider.key} />
                            {LABELS[provider.key]
                                ? t(LABELS[provider.key])
                                : provider.label}
                        </a>
                    </Button>
                ))}
                {errors.social && (
                    <InputError
                        message={errors.social}
                        className="text-center"
                    />
                )}
            </div>

            {separator && <OrSeparator>{separator}</OrSeparator>}
        </>
    );
}

export function OrSeparator({ children }: { children: ReactNode }) {
    return (
        <div className="relative my-6">
            <div className="absolute inset-0 flex items-center">
                <Separator className="w-full" />
            </div>
            <div className="relative flex justify-center text-xs uppercase">
                <span className="bg-background px-2 text-muted-foreground">
                    {children}
                </span>
            </div>
        </div>
    );
}

/** Uradni znaki ponudnikov (barve po njihovih smernicah za gumbe za prijavo). */
export function ProviderIcon({ provider }: { provider: string }) {
    if (provider === 'google') {
        return (
            <svg viewBox="0 0 24 24" className="size-4" aria-hidden>
                <path
                    fill="#4285F4"
                    d="M23.52 12.27c0-.85-.08-1.67-.22-2.45H12v4.64h6.47a5.53 5.53 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.57-5.17 3.57-8.82Z"
                />
                <path
                    fill="#34A853"
                    d="M12 24c3.24 0 5.96-1.07 7.95-2.91l-3.88-3c-1.08.72-2.45 1.15-4.07 1.15-3.13 0-5.78-2.11-6.73-4.95H1.28v3.1A12 12 0 0 0 12 24Z"
                />
                <path
                    fill="#FBBC05"
                    d="M5.27 14.29A7.2 7.2 0 0 1 4.9 12c0-.8.14-1.57.37-2.29v-3.1H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.39l3.99-3.1Z"
                />
                <path
                    fill="#EA4335"
                    d="M12 4.77c1.76 0 3.34.61 4.59 1.8l3.44-3.44A11.53 11.53 0 0 0 12 0 12 12 0 0 0 1.28 6.61l3.99 3.1C6.22 6.88 8.87 4.77 12 4.77Z"
                />
            </svg>
        );
    }

    if (provider === 'facebook') {
        return (
            <svg viewBox="0 0 24 24" className="size-4" aria-hidden>
                <path
                    fill="#1877F2"
                    d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07c0 6.02 4.39 11.02 10.13 11.93v-8.44H7.08v-3.49h3.05V9.41c0-3.02 1.79-4.7 4.53-4.7 1.31 0 2.69.24 2.69.24v2.97h-1.52c-1.49 0-1.96.93-1.96 1.89v2.26h3.33l-.53 3.49h-2.8V24C19.61 23.09 24 18.09 24 12.07Z"
                />
            </svg>
        );
    }

    return null;
}

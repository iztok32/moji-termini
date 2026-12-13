import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import ImpersonationBanner from '@/components/impersonation-banner';
import PreferenceControls from '@/components/preference-controls';
import { Button } from '@/components/ui/button';
import { home, login, myBookings, register } from '@/routes';
import { company as companyPage } from '@/routes/site';
import { t } from '@/lib/i18n';

type SiteProps = {
    company?: { name: string; slug: string };
};

/** Javne strani podjetja: glava z imenom podjetja in prijavo, brez menija aplikacije. */
export default function SiteLayout({ children }: { children: ReactNode }) {
    const { auth, company } = usePage<SiteProps>().props;

    return (
        <div className="flex min-h-svh flex-col bg-muted/30">
            <header className="border-b bg-background">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4">
                    {company ? (
                        <Link
                            href={companyPage(company.slug)}
                            className="truncate text-lg font-semibold"
                        >
                            {company.name}
                        </Link>
                    ) : (
                        <Link
                            href={home()}
                            className="flex items-center gap-2 font-semibold"
                        >
                            <AppLogoIcon className="size-6 fill-current" />
                            {t('Moji termini')}
                        </Link>
                    )}
                    <nav className="flex shrink-0 items-center gap-2">
                        <PreferenceControls className="mr-1" />
                        {auth.user ? (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={myBookings()}>
                                    {t('Moje rezervacije')}
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button variant="ghost" size="sm" asChild>
                                    <Link href={login()}>{t('Prijava')}</Link>
                                </Button>
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={register()}>
                                        {t('Registracija')}
                                    </Link>
                                </Button>
                            </>
                        )}
                    </nav>
                </div>
            </header>

            <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
                {children}
            </main>

            <footer className="border-t bg-background py-4 text-center text-xs text-muted-foreground">
                {t('Rezervacije omogoča')}{' '}
                <Link href={home()} className="font-medium hover:underline">
                    {t('Moji termini')}
                </Link>
            </footer>
            <ImpersonationBanner />
        </div>
    );
}

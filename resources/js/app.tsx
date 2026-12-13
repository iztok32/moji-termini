import { createInertiaApp, router } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import { currentLocale, loadLocale } from '@/lib/i18n';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import SiteLayout from '@/layouts/site-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// Slovar jezika strani (html lang) mora biti naložen pred prvim izrisom
await loadLocale(document.documentElement.lang || 'sl');

// Jezik se je zamenjal (izbirnik, prijava uporabnika z drugim jezikom): nov slovar z novim nalaganjem
// ('navigate' se ob obrazcu, ki se vrne na isti naslov, ne sproži, zato tudi 'success')
const reloadOnLocaleChange = (locale: unknown) => {
    if (locale !== currentLocale()) {
        window.location.reload();
    }
};
router.on('navigate', (event) =>
    reloadOnLocaleChange(event.detail.page.props.locale),
);
router.on('success', (event) =>
    reloadOnLocaleChange(event.detail.page.props.locale),
);

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return null;
            case name.startsWith('site/'):
                return SiteLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();

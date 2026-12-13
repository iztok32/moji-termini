import { Head, router } from '@inertiajs/react';
import { Check } from 'lucide-react';
import AppearanceTabs from '@/components/appearance-tabs';
import Heading from '@/components/heading';
import { COLOR_THEMES, useColorTheme } from '@/hooks/use-color-theme';
import { lt, t, useLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { update as updateLocale } from '@/routes/locale';

export default function Appearance() {
    const { colorTheme, updateColorTheme } = useColorTheme();
    const { locale, locales } = useLocale();

    return (
        <>
            <Head title={t('Nastavitve videza')} />

            <h1 className="sr-only">{t('Nastavitve videza')}</h1>

            <div className="space-y-10">
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title={t('Nastavitve videza')}
                        description={t('Prilagodite videz vmesnika')}
                    />
                    <AppearanceTabs />
                </div>

                <div className="space-y-4">
                    <Heading
                        variant="small"
                        title={t('Barvna tema')}
                        description={t(
                            'Primarna barva gumbov in poudarkov. Velja za ta brskalnik.',
                        )}
                    />
                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                        {COLOR_THEMES.map((theme) => (
                            <button
                                key={theme.value}
                                type="button"
                                onClick={() => updateColorTheme(theme.value)}
                                className={cn(
                                    'flex items-center gap-2 rounded-md border px-2.5 py-2 text-sm transition-colors hover:bg-accent',
                                    colorTheme === theme.value &&
                                        'border-primary ring-1 ring-primary',
                                )}
                            >
                                <span
                                    className="size-4 shrink-0 rounded-sm"
                                    style={{ backgroundColor: theme.preview }}
                                />
                                <span className="truncate">{theme.name}</span>
                            </button>
                        ))}
                    </div>
                </div>

                <div className="space-y-4">
                    <Heading
                        variant="small"
                        title={t('Jezik')}
                        description={t(
                            'Jezik vmesnika in e-poštnih sporočil, ki jih prejmete.',
                        )}
                    />
                    <div className="flex flex-wrap gap-2">
                        {Object.entries(locales).map(([code, name]) => (
                            <button
                                key={code}
                                type="button"
                                onClick={() =>
                                    code !== locale &&
                                    router.post(updateLocale(), {
                                        locale: code,
                                    })
                                }
                                className={cn(
                                    'flex items-center gap-2 rounded-md border px-3 py-2 text-sm transition-colors hover:bg-accent',
                                    code === locale &&
                                        'border-primary ring-1 ring-primary',
                                )}
                            >
                                {name}
                                {code === locale && (
                                    <Check className="size-4 text-primary" />
                                )}
                            </button>
                        ))}
                    </div>
                </div>
            </div>
        </>
    );
}

Appearance.layout = {
    breadcrumbs: [
        {
            title: lt('Nastavitve videza'),
            href: editAppearance(),
        },
    ],
};

import { router } from '@inertiajs/react';
import { Check, ChevronDown } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { t, useLocale } from '@/lib/i18n';
import { update } from '@/routes/locale';

/** Zastavice v public/images/flags (angleščina z britansko). */
const FLAGS: Record<string, string> = {
    sl: 'si',
    en: 'gb',
    de: 'de',
    it: 'it',
    hr: 'hr',
};

function Flag({ locale }: { locale: string }) {
    return (
        <img
            src={`/images/flags/${FLAGS[locale] ?? locale}.png`}
            alt=""
            className="h-3 w-5 rounded-[2px] object-cover shadow-xs"
        />
    );
}

/** Izbira jezika vmesnika; po izbiri se stran naloži znova v novem jeziku. */
export default function LanguageSwitcher() {
    const { locale, locales } = useLocale();

    const switchTo = (next: string) => {
        if (next !== locale) {
            router.post(update(), { locale: next }, { preserveScroll: true });
        }
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="sm"
                    className="gap-1.5 px-2 uppercase"
                    aria-label={t('Jezik')}
                >
                    <Flag locale={locale} />
                    {locale}
                    <ChevronDown className="size-3.5 opacity-60" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-44">
                {Object.entries(locales).map(([code, name]) => (
                    <DropdownMenuItem
                        key={code}
                        onSelect={() => switchTo(code)}
                        className="cursor-pointer justify-between"
                    >
                        <span className="flex items-center gap-2.5">
                            <Flag locale={code} />
                            {name}
                        </span>
                        {code === locale && <Check className="size-4" />}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

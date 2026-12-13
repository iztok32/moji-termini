import { Check, Moon, Sun } from 'lucide-react';
import {
    ContextMenu,
    ContextMenuContent,
    ContextMenuItem,
    ContextMenuLabel,
    ContextMenuSeparator,
    ContextMenuTrigger,
} from '@/components/ui/context-menu';
import { Switch } from '@/components/ui/switch';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useAppearance } from '@/hooks/use-appearance';
import { COLOR_THEMES, useColorTheme } from '@/hooks/use-color-theme';
import { t } from '@/lib/i18n';

/** Stikalo svetla/temna tema; desni klik odpre izbiro barvne teme. */
export default function ThemeToggle() {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const { colorTheme, updateColorTheme } = useColorTheme();
    const isDark = resolvedAppearance === 'dark';

    return (
        <ContextMenu>
            <Tooltip>
                <ContextMenuTrigger asChild>
                    <TooltipTrigger asChild>
                        <div className="relative inline-flex items-center">
                            <Switch
                                checked={isDark}
                                onCheckedChange={(checked) =>
                                    updateAppearance(checked ? 'dark' : 'light')
                                }
                                aria-label={t('Svetla ali temna tema')}
                                className="h-5 w-9 data-[state=checked]:bg-slate-700 data-[state=unchecked]:bg-slate-200"
                            />
                            <Sun
                                className={`pointer-events-none absolute left-1 size-3 text-orange-500 transition-opacity ${isDark ? 'opacity-0' : 'opacity-100'}`}
                            />
                            <Moon
                                className={`pointer-events-none absolute right-1 size-3 text-blue-300 transition-opacity ${isDark ? 'opacity-100' : 'opacity-0'}`}
                            />
                        </div>
                    </TooltipTrigger>
                </ContextMenuTrigger>
                <TooltipContent>{t('Desni klik: barvna tema')}</TooltipContent>
            </Tooltip>
            <ContextMenuContent className="w-52">
                <ContextMenuLabel>{t('Barvna tema')}</ContextMenuLabel>
                <ContextMenuSeparator />
                <div className="max-h-96 overflow-y-auto">
                    {COLOR_THEMES.map((theme) => (
                        <ContextMenuItem
                            key={theme.value}
                            onSelect={() => updateColorTheme(theme.value)}
                            className="cursor-pointer justify-between"
                        >
                            <span className="flex items-center gap-2">
                                <span
                                    className="size-4 rounded-sm border"
                                    style={{ backgroundColor: theme.preview }}
                                />
                                {theme.name}
                            </span>
                            {colorTheme === theme.value && (
                                <Check className="size-4" />
                            )}
                        </ContextMenuItem>
                    ))}
                </div>
            </ContextMenuContent>
        </ContextMenu>
    );
}

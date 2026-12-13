import { useSyncExternalStore } from 'react';

/** Barvne teme (primarna barva); barve so v app.css, seznam mora ustrezati config/app.php. */
export const COLOR_THEMES = [
    { value: 'zinc', name: 'Zinc', preview: '#71717a' },
    { value: 'slate', name: 'Slate', preview: '#64748b' },
    { value: 'blue', name: 'Blue', preview: '#3b82f6' },
    { value: 'indigo', name: 'Indigo', preview: '#6366f1' },
    { value: 'violet', name: 'Violet', preview: '#8b5cf6' },
    { value: 'purple', name: 'Purple', preview: '#a855f7' },
    { value: 'fuchsia', name: 'Fuchsia', preview: '#d946ef' },
    { value: 'pink', name: 'Pink', preview: '#ec4899' },
    { value: 'rose', name: 'Rose', preview: '#f43f5e' },
    { value: 'red', name: 'Red', preview: '#ef4444' },
    { value: 'orange', name: 'Orange', preview: '#f97316' },
    { value: 'amber', name: 'Amber', preview: '#f59e0b' },
    { value: 'yellow', name: 'Yellow', preview: '#eab308' },
    { value: 'lime', name: 'Lime', preview: '#84cc16' },
    { value: 'green', name: 'Green', preview: '#22c55e' },
    { value: 'emerald', name: 'Emerald', preview: '#10b981' },
    { value: 'teal', name: 'Teal', preview: '#14b8a6' },
    { value: 'cyan', name: 'Cyan', preview: '#06b6d4' },
] as const;

export type ColorTheme = (typeof COLOR_THEMES)[number]['value'];

const listeners = new Set<() => void>();

const current = (): ColorTheme =>
    (typeof document !== 'undefined' &&
        (document.documentElement.dataset.theme as ColorTheme)) ||
    'zinc';

const subscribe = (callback: () => void) => {
    listeners.add(callback);

    return () => listeners.delete(callback);
};

/**
 * Barvna tema: v piškotku (predloga jo nastavi že na strežniku, brez utripanja) in na
 * html[data-theme]. Zinc je privzeta, zato atributa nima.
 */
export function useColorTheme(): {
    colorTheme: ColorTheme;
    updateColorTheme: (theme: ColorTheme) => void;
} {
    const colorTheme = useSyncExternalStore(
        subscribe,
        current,
        (): ColorTheme => 'zinc',
    );

    const updateColorTheme = (theme: ColorTheme): void => {
        if (theme === 'zinc') {
            delete document.documentElement.dataset.theme;
        } else {
            document.documentElement.dataset.theme = theme;
        }

        document.cookie = `color_theme=${theme};path=/;max-age=${365 * 24 * 60 * 60};SameSite=Lax`;
        listeners.forEach((listener) => listener());
    };

    return { colorTheme, updateColorTheme };
}

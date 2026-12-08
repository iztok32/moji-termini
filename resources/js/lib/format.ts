/**
 * Datum iz props (Y-m-d ali Y-m-d\TH:i) v slovenski zapis "8. 12. 2026".
 */
export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    const [year, month, day] = value.slice(0, 10).split('-').map(Number);

    return `${day}. ${month}. ${year}`;
}

/**
 * Prva napaka validacije za obvestilo (toast).
 */
export function firstError(errors: Record<string, string>): string {
    return Object.values(errors)[0] ?? 'Prišlo je do napake.';
}

/**
 * Naslov (slug) iz imena: brez šumnikov, male črke, vezaji.
 */
export function slugify(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

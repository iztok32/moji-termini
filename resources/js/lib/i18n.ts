import { usePage } from '@inertiajs/react';

/**
 * Prevodi vmesnika. Ključ je slovensko besedilo, prevodi za ostale jezike so v
 * lang/{jezik}.json (sl.json ima samo angleške ključe ogrodja) – iste datoteke uporablja tudi Laravel (__()).
 * Slovar se naloži pred zagonom aplikacije; ob menjavi jezika se stran naloži znova.
 */

type Messages = Record<string, string>;

const loaders = import.meta.glob<{ default: Messages }>('/lang/*.json');

/** Jezik za Intl (datumi, števila). */
const INTL_LOCALES: Record<string, string> = {
    sl: 'sl-SI',
    en: 'en-GB',
    de: 'de-DE',
    it: 'it-IT',
    hr: 'hr-HR',
};

/** Vrstni red množinskih oblik v prevodih (kategorije CLDR). */
const PLURAL_ORDER: Intl.LDMLPluralRule[] = [
    'zero',
    'one',
    'two',
    'few',
    'many',
    'other',
];

let locale = 'sl';
let messages: Messages = {};

export async function loadLocale(next: string): Promise<void> {
    const loader = loaders[`/lang/${next}.json`];
    messages = loader ? (await loader()).default : {};
    locale = next;
}

export function currentLocale(): string {
    return locale;
}

export function intlLocale(): string {
    return INTL_LOCALES[locale] ?? 'sl-SI';
}

/** Prevod z zamenjavami ":ime" (kot Laravel). */
export function t(
    key: string,
    replacements: Record<string, string | number> = {},
): string {
    let text = messages[key] || key;

    // daljša imena najprej, da :role ne zamenja dela :role2 (kot Laravel)
    const entries = Object.entries(replacements).sort(
        ([a], [b]) => b.length - a.length,
    );

    for (const [name, value] of entries) {
        text = text.replaceAll(`:${name}`, String(value));
    }

    return text;
}

/**
 * Označi besedilo za prevod brez prevajanja (npr. v konstantah izven komponent, ki se
 * prevedejo šele ob izrisu s t()). Tako ga najde tudi skripta za prevode.
 */
export function lt<T extends string>(key: T): T {
    return key;
}

/**
 * Množinska oblika: forms so slovenske oblike "ena|dve|tri-štiri|pet" (ključ prevoda),
 * prevod ima oblike v vrstnem redu kategorij CLDR za svoj jezik (en: "one|other").
 */
export function pluralForm(count: number, forms: string): string {
    const options = t(forms).split('|');
    const rules = new Intl.PluralRules(intlLocale());
    const categories = PLURAL_ORDER.filter((c) =>
        rules.resolvedOptions().pluralCategories.includes(c),
    );
    const index = categories.indexOf(rules.select(count));

    return options[Math.min(Math.max(index, 0), options.length - 1)];
}

/** Trenutni jezik in podprti jeziki iz props strežnika. */
export function useLocale(): {
    locale: string;
    locales: Record<string, string>;
} {
    const { locale, locales } = usePage().props;

    return { locale, locales };
}

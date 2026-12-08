/** Prosojna različica barve (deluje tudi s CSS spremenljivkami). */
export const tint = (color: string, percent: number) =>
    `color-mix(in oklch, ${color} ${percent}%, transparent)`;

/**
 * Primeri ponudbe za okrasne slike na javnih straneh (ikone iz OFFER_ICONS in barve predlog),
 * da so strani žive tudi brez podatkov iz baze.
 */
export const DEMO_OFFERS = [
    { name: 'Frizerski salon', icon: 'scissors', color: '#db2777' },
    { name: 'Skupinska vadba', icon: 'users', color: '#7c3aed' },
    { name: 'Sobe', icon: 'bed-double', color: '#0f766e' },
    { name: 'Teniška igrišča', icon: 'trophy', color: '#ea580c' },
    { name: 'Posveti', icon: 'stethoscope', color: '#2563eb' },
    { name: 'Najem avtomobilov', icon: 'car', color: '#0891b2' },
] as const;

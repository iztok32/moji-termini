import { useSyncExternalStore } from 'react';

/** Uporabnik, čigar pogled želi superadmin prevzeti (s podjetjem se pogled odpre v njem). */
export type ImpersonationTarget = {
    id: number;
    name: string;
    email?: string;
    company?: { id: number; name: string };
    role?: string;
};

// Majhna shramba: prevzem se zahteva od kjerkoli (tudi iz spustnega menija),
// potrditveno okno pa je izrisano enkrat v postavitvi aplikacije.
let pending: ImpersonationTarget | null = null;
const listeners = new Set<() => void>();

function set(target: ImpersonationTarget | null) {
    pending = target;
    listeners.forEach((listener) => listener());
}

/** Odpre potrditveno okno za prevzem pogleda. */
export function impersonate(target: ImpersonationTarget) {
    set(target);
}

export function cancelImpersonation() {
    set(null);
}

export function usePendingImpersonation(): ImpersonationTarget | null {
    return useSyncExternalStore(
        (listener) => {
            listeners.add(listener);

            return () => listeners.delete(listener);
        },
        () => pending,
        () => null,
    );
}

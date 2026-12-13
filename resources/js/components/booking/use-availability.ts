import { useEffect, useState } from 'react';
import { t } from '@/lib/i18n';

type Params = Record<string, string | number | null | undefined>;

/**
 * Nalaganje razpoložljivosti za tip ponudbe. Ob spremembi parametrov se prejšnja zahteva
 * prekliče; reloadKey omogoča ponovno nalaganje (npr. po napaki "termin ni več prost").
 */
export function useAvailability<T>(
    url: string,
    params: Params | null,
    reloadKey = 0,
) {
    const [data, setData] = useState<T | null>(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const key = params ? JSON.stringify(params) : null;

    useEffect(() => {
        if (!key) {
            setData(null);

            return;
        }

        const controller = new AbortController();
        const query = new URLSearchParams();
        Object.entries(JSON.parse(key) as Params).forEach(([name, value]) => {
            if (value !== null && value !== undefined && value !== '') {
                query.set(name, String(value));
            }
        });

        setLoading(true);
        setError(null);

        fetch(`${url}?${query}`, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            signal: controller.signal,
        })
            .then(async (response) => {
                const body = await response.json();

                if (!response.ok) {
                    throw new Error(
                        body?.message ?? t('Napaka pri nalaganju.'),
                    );
                }

                setData(body as T);
            })
            .catch((e: Error) => {
                if (e.name !== 'AbortError') {
                    setError(e.message);
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            });

        return () => controller.abort();
    }, [url, key, reloadKey]);

    return { data, loading, error };
}

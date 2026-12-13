import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';

/**
 * Iskanje po seznamu: ob potrditvi naloži stran s parametrom q.
 */
export function SearchForm({
    url,
    value,
    placeholder = t('Iskanje …'),
}: {
    url: string;
    value: string;
    placeholder?: string;
}) {
    const [q, setQ] = useState(value);

    return (
        <form
            className="relative w-full max-w-xs"
            onSubmit={(e) => {
                e.preventDefault();
                router.get(url, q ? { q } : {}, {
                    preserveState: true,
                    replace: true,
                });
            }}
        >
            <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
                type="search"
                value={q}
                onChange={(e) => setQ(e.target.value)}
                placeholder={placeholder}
                className="pl-8"
            />
        </form>
    );
}

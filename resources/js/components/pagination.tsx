import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

/**
 * Preprosto listanje za Laravelov paginator (prejšnja / naslednja stran).
 */
export function Pagination({ page }: { page: Paginated<unknown> }) {
    if (page.last_page <= 1) {
        return null;
    }

    return (
        <div className="flex items-center justify-between text-sm text-muted-foreground">
            <span>
                {t('Stran :page od :pages · skupaj :total', {
                    page: page.current_page,
                    pages: page.last_page,
                    total: page.total,
                })}
            </span>
            <div className="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    disabled={!page.prev_page_url}
                    asChild={!!page.prev_page_url}
                >
                    {page.prev_page_url ? (
                        <Link href={page.prev_page_url} preserveScroll>
                            {t('Prejšnja')}
                        </Link>
                    ) : (
                        t('Prejšnja')
                    )}
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    disabled={!page.next_page_url}
                    asChild={!!page.next_page_url}
                >
                    {page.next_page_url ? (
                        <Link href={page.next_page_url} preserveScroll>
                            {t('Naslednja')}
                        </Link>
                    ) : (
                        t('Naslednja')
                    )}
                </Button>
            </div>
        </div>
    );
}

import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-react';
import type { ReactNode } from 'react';
import { TableHead } from '@/components/ui/table';
import { cn } from '@/lib/utils';

export type SortState = { sort: string; dir: 'asc' | 'desc' };

/**
 * Glava stolpca, ki ob kliku razvrsti seznam (ponovni klik obrne smer).
 * Za besedilne stolpce je prva smer naraščajoča, za številke in datume padajoča.
 */
export function SortableHead({
    column,
    state,
    onSort,
    numeric = false,
    className,
    children,
}: {
    column: string;
    state: SortState;
    onSort: (next: SortState) => void;
    numeric?: boolean;
    className?: string;
    children: ReactNode;
}) {
    const active = state.sort === column;
    const Icon = !active
        ? ArrowUpDown
        : state.dir === 'asc'
          ? ArrowUp
          : ArrowDown;

    const toggle = () =>
        onSort({
            sort: column,
            dir: active
                ? state.dir === 'asc'
                    ? 'desc'
                    : 'asc'
                : numeric
                  ? 'desc'
                  : 'asc',
        });

    return (
        <TableHead
            className={className}
            aria-sort={
                active
                    ? state.dir === 'asc'
                        ? 'ascending'
                        : 'descending'
                    : undefined
            }
        >
            <button
                type="button"
                onClick={toggle}
                className={cn(
                    '-ml-2 inline-flex items-center gap-1 rounded px-2 py-1 hover:bg-muted',
                    active && 'text-foreground',
                )}
            >
                {children}
                <Icon className={cn('size-3.5', !active && 'opacity-40')} />
            </button>
        </TableHead>
    );
}

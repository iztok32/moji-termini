import { cn } from '@/lib/utils';
import type { BookingStatus } from '@/types/booking';

const STYLES: Record<BookingStatus, string> = {
    pending:
        'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
    confirmed:
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
    completed: 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300',
    cancelled: 'bg-muted text-muted-foreground',
    rejected: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    no_show: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
};

export default function StatusBadge({
    status,
    label,
}: {
    status: BookingStatus;
    label: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded px-1.5 py-0.5 text-[11px] font-medium whitespace-nowrap',
                STYLES[status],
            )}
        >
            {label}
        </span>
    );
}

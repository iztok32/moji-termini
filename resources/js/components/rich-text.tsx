import { cn } from '@/lib/utils';

/** Prikaz oblikovanega besedila; HTML je očiščen na strežniku (App\Support\RichText). */
export default function RichText({
    html,
    className,
}: {
    html: string;
    className?: string;
}) {
    return (
        <div
            className={cn('rich-text', className)}
            dangerouslySetInnerHTML={{ __html: html }}
        />
    );
}

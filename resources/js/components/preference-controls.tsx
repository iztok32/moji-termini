import LanguageSwitcher from '@/components/language-switcher';
import ThemeToggle from '@/components/theme-toggle';
import { cn } from '@/lib/utils';

/** Izbira jezika in teme za glave strani. */
export default function PreferenceControls({
    className,
}: {
    className?: string;
}) {
    return (
        <div className={cn('flex items-center gap-2', className)}>
            <LanguageSwitcher />
            <ThemeToggle />
        </div>
    );
}

import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { intlLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';

// Gradniki obrazcev ponudbe

export const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 outline-none disabled:opacity-50';

export function numberOrNull(value: string): number | null {
    return value === '' ? null : Number(value);
}

export function Field({
    label,
    htmlFor,
    error,
    hint,
    className,
    children,
}: {
    label: string;
    htmlFor?: string;
    error?: string;
    hint?: ReactNode;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid content-start gap-1.5', className)}>
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            {hint && !error && (
                <p className="text-xs text-muted-foreground">{hint}</p>
            )}
            <InputError message={error} />
        </div>
    );
}

export function CheckRow({
    id,
    checked,
    onChange,
    label,
    description,
    disabled,
}: {
    id: string;
    checked: boolean;
    onChange: (value: boolean) => void;
    label: string;
    description?: string;
    disabled?: boolean;
}) {
    return (
        <div className="flex items-start gap-3 rounded-md border p-3">
            <Checkbox
                id={id}
                checked={checked}
                disabled={disabled}
                onCheckedChange={(value) => onChange(value === true)}
                className="mt-0.5"
            />
            <div className="grid gap-0.5">
                <Label htmlFor={id} className="font-medium">
                    {label}
                </Label>
                {description && (
                    <p className="text-xs text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
        </div>
    );
}

/** Izbira več možnosti (npr. izvajalci storitve, dnevi v tednu). */
export function MultiCheck({
    options,
    value,
    onChange,
    disabled,
}: {
    options: { value: number; label: string }[];
    value: number[];
    onChange: (value: number[]) => void;
    disabled?: boolean;
}) {
    const toggle = (option: number) =>
        onChange(
            value.includes(option)
                ? value.filter((v) => v !== option)
                : [...value, option],
        );

    return (
        <div className="flex flex-wrap gap-1.5">
            {options.map((option) => (
                <button
                    key={option.value}
                    type="button"
                    disabled={disabled}
                    onClick={() => toggle(option.value)}
                    className={cn(
                        'rounded-md border px-2.5 py-1 text-sm transition disabled:opacity-50',
                        value.includes(option.value)
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'hover:bg-accent',
                    )}
                >
                    {option.label}
                </button>
            ))}
        </div>
    );
}

export function formatPrice(price: number | null): string {
    return price === null
        ? '–'
        : new Intl.NumberFormat(intlLocale(), {
              style: 'currency',
              currency: 'EUR',
          }).format(price);
}

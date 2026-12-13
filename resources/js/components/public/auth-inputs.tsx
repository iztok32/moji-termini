// Vnosna polja in gumbi obrazcev za prijavo (ikona v polju, prikaz gesla, gumb z nalaganjem).
import { ArrowRight, Eye, EyeOff, LoaderCircle, Lock } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { t } from '@/lib/i18n';

type InputProps = ComponentProps<typeof Input>;

/** Polje z ikono na levi in poljubnim dodatkom na desni. */
export function IconInput({
    icon: Icon,
    trailing,
    className,
    ...props
}: InputProps & {
    icon: React.ComponentType<{ className?: string }>;
    trailing?: ReactNode;
}) {
    return (
        <div className="relative">
            <Icon className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
                className={cn(
                    'h-11 bg-background/60 pl-10',
                    trailing ? 'pr-10' : null,
                    className,
                )}
                {...props}
            />
            {trailing}
        </div>
    );
}

/** Polje za geslo z gumbom za prikaz oziroma skritje vnosa. */
export function PasswordInput(props: Omit<InputProps, 'type'>) {
    const [visible, setVisible] = useState(false);

    return (
        <IconInput
            icon={Lock}
            type={visible ? 'text' : 'password'}
            {...props}
            trailing={
                <button
                    type="button"
                    tabIndex={-1}
                    onClick={() => setVisible((v) => !v)}
                    aria-label={visible ? t('Skrij geslo') : t('Prikaži geslo')}
                    className="absolute top-1/2 right-3 -translate-y-1/2 text-muted-foreground transition-colors hover:text-foreground"
                >
                    {visible ? (
                        <EyeOff className="size-4" />
                    ) : (
                        <Eye className="size-4" />
                    )}
                </button>
            }
        />
    );
}

/** Glavni gumb obrazca čez celo širino. */
export function SubmitButton({
    processing,
    children,
    className,
    ...props
}: ComponentProps<typeof Button> & { processing?: boolean }) {
    return (
        <Button
            type="submit"
            size="lg"
            disabled={processing}
            className={cn('group h-11 w-full', className)}
            {...props}
        >
            {processing ? (
                <LoaderCircle className="size-4 animate-spin" />
            ) : null}
            {children}
            {!processing && (
                <ArrowRight className="size-4 transition-transform group-hover:translate-x-0.5" />
            )}
        </Button>
    );
}

/** Zeleno obvestilo nad obrazcem (npr. »povezava je poslana«). */
export function StatusMessage({ children }: { children: ReactNode }) {
    return (
        <div className="mb-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-center text-sm font-medium text-emerald-700 dark:text-emerald-400">
            {children}
        </div>
    );
}

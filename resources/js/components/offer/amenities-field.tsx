import { Plus, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { amenityIcon } from '@/lib/amenity-icons';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { AmenityOption } from '@/types/offer';

/** Izbira opreme: postavke iz kataloga (z ikonami) in lastne postavke. */
export default function AmenitiesField({
    options,
    value,
    onChange,
}: {
    options: AmenityOption[];
    value: string[];
    onChange: (value: string[]) => void;
}) {
    const [custom, setCustom] = useState('');
    const keys = new Set(options.map((o) => o.key));
    const customItems = value.filter((v) => !keys.has(v));

    const toggle = (key: string) =>
        onChange(
            value.includes(key)
                ? value.filter((v) => v !== key)
                : [...value, key],
        );

    const addCustom = () => {
        const item = custom.trim();

        if (item && !value.includes(item)) {
            onChange([...value, item]);
        }

        setCustom('');
    };

    return (
        <div className="grid gap-3">
            <div className="flex flex-wrap gap-1.5">
                {options.map((option) => {
                    const Icon = amenityIcon(option.key);
                    const selected = value.includes(option.key);

                    return (
                        <button
                            key={option.key}
                            type="button"
                            aria-pressed={selected}
                            onClick={() => toggle(option.key)}
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs transition',
                                selected
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:border-primary/50 hover:text-foreground',
                            )}
                        >
                            <Icon className="size-3.5" />
                            {option.label}
                        </button>
                    );
                })}
                {customItems.map((item) => (
                    <span
                        key={item}
                        className="inline-flex items-center gap-1 rounded-full border border-primary bg-primary py-1 pr-1 pl-2.5 text-xs text-primary-foreground"
                    >
                        {item}
                        <button
                            type="button"
                            aria-label={t('Odstrani')}
                            onClick={() =>
                                onChange(value.filter((v) => v !== item))
                            }
                            className="rounded-full p-0.5 hover:bg-white/20"
                        >
                            <X className="size-3" />
                        </button>
                    </span>
                ))}
            </div>
            <div className="flex gap-2">
                <Input
                    value={custom}
                    maxLength={80}
                    placeholder={t('Druga oprema, npr. Savna')}
                    onChange={(e) => setCustom(e.target.value)}
                    onKeyDown={(e) => {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            addCustom();
                        }
                    }}
                />
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="h-9"
                    disabled={!custom.trim()}
                    onClick={addCustom}
                >
                    <Plus />
                    {t('Dodaj')}
                </Button>
            </div>
        </div>
    );
}

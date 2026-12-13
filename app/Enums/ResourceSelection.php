<?php

namespace App\Enums;

/**
 * Kdo izbere konkreten vir ob rezervaciji.
 */
enum ResourceSelection: string
{
    // Stranka izbere vir (konja, frizerja, sobo)
    case Customer = 'customer';

    // Sistem dodeli prvi prost vir
    case Auto = 'auto';

    // Vir dodeli osebje naknadno (npr. konja pred uro jahanja)
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Customer => __('Izbere stranka'),
            self::Auto => __('Dodeli se samodejno'),
            self::Staff => __('Dodeli osebje kasneje'),
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $selection) => ['value' => $selection->value, 'label' => $selection->label()], self::cases());
    }
}

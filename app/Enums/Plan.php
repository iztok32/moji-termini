<?php

namespace App\Enums;

/**
 * Mesečni paket podjetja. Katere module vsebuje, je zapisano v config/modules.php.
 */
enum Plan: string
{
    case Basic = 'basic';
    case Pro = 'pro';
    case Business = 'business';

    public function label(): string
    {
        return match ($this) {
            self::Basic => 'Osnovni',
            self::Pro => 'Pro',
            self::Business => 'Poslovni',
        };
    }
}

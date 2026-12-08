<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';
    case Completed = 'completed';
    case NoShow = 'no_show';

    // Statusi, pri katerih rezervacija zaseda vir
    public const ACTIVE = ['pending', 'confirmed'];

    public function isActive(): bool
    {
        return in_array($this->value, self::ACTIVE, true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Čaka na potrditev',
            self::Confirmed => 'Potrjena',
            self::Cancelled => 'Odpovedana',
            self::Rejected => 'Zavrnjena',
            self::Completed => 'Zaključena',
            self::NoShow => 'Ni prišel',
        };
    }
}

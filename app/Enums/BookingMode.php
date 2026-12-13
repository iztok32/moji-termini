<?php

namespace App\Enums;

/**
 * Način rezervacije, ki ga določi tip ponudbe.
 */
enum BookingMode: string
{
    // Ponavljajoč se termin s kapaciteto (jahanje, skupinska vadba, delavnica)
    case Timeslot = 'timeslot';

    // Storitev s trajanjem pri izvajalcu (frizer, masaža, posvet)
    case Service = 'service';

    // Obdobje od datuma do datuma (najem avta, hiška, hotelska soba)
    case Nightly = 'nightly';

    // Prosto izbran interval ur (igrišče, dvorana, sejna soba)
    case Hourly = 'hourly';

    public function label(): string
    {
        return match ($this) {
            self::Timeslot => __('Termini s kapaciteto'),
            self::Service => __('Storitve s trajanjem'),
            self::Nightly => __('Dnevi / nočitve (od–do)'),
            self::Hourly => __('Urni najem'),
        };
    }

    public function example(): string
    {
        return match ($this) {
            self::Timeslot => __('Ure jahanja, skupinska vadba, delavnice'),
            self::Service => __('Frizer, masaža, posveti'),
            self::Nightly => __('Sobe, počitniške hiške, najem avta ali opreme'),
            self::Hourly => __('Igrišča, dvorane, sejne sobe'),
        };
    }

    /**
     * @return list<array{value: string, label: string, example: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $mode) => [
            'value' => $mode->value,
            'label' => $mode->label(),
            'example' => $mode->example(),
        ], self::cases());
    }
}

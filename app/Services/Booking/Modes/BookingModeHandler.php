<?php

namespace App\Services\Booking\Modes;

use App\Models\Booking;
use App\Models\ResourceType;
use App\Services\Booking\BookingDraft;
use App\Services\Booking\BookingException;

/**
 * Način rezervacije: izračun razpoložljivosti za izbirnik in preverjanje konkretne rezervacije.
 */
interface BookingModeHandler
{
    /**
     * Pravila validacije vhodnih podatkov, specifičnih za način.
     *
     * @return array<string, mixed>
     */
    public function rules(ResourceType $type): array;

    /**
     * Pravila validacije poizvedbe po razpoložljivosti.
     *
     * @return array<string, mixed>
     */
    public function availabilityRules(): array;

    /**
     * Podatki za izbirnik. $privileged (osebje) vidi tudi čase izven okna za rezervacije.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function availability(ResourceType $type, array $query, bool $privileged): array;

    /**
     * Preveri vhod in vrne predlog rezervacije. $privileged (osebje) obide okno za rezervacije
     * vnaprej. $ignore se ne šteje med zasedenost (pri spremembi rezervacije).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws BookingException
     */
    public function draft(ResourceType $type, array $input, bool $privileged, ?Booking $ignore = null): BookingDraft;
}

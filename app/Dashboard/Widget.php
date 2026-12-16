<?php

namespace App\Dashboard;

/**
 * Gradnik nadzorne plošče. Pojavi se, če velja za podjetje in uporabnika (applies), podatke pa
 * vrne data(); izris je v resources/js/components/dashboard (ključ = ime komponente).
 */
abstract class Widget
{
    /** Stalni ključ (tudi za kasnejše shranjevanje postavitve). */
    abstract public function key(): string;

    abstract public function applies(DashboardContext $context): bool;

    /**
     * @return array<string, mixed>
     */
    abstract public function data(DashboardContext $context): array;

    /** Širina v mreži: full (cela vrstica) ali half (polovica na širokem zaslonu). */
    public function size(DashboardContext $context): string
    {
        return 'full';
    }
}

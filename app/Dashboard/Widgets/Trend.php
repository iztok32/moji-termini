<?php

namespace App\Dashboard\Widgets;

use App\Dashboard\DashboardContext;
use App\Dashboard\Widget;
use App\Models\Booking;

/**
 * Nove rezervacije po tednih (zadnjih 12 tednov); za tiste, ki vidijo vse rezervacije.
 */
class Trend extends Widget
{
    private const WEEKS = 12;

    public function key(): string
    {
        return 'trend';
    }

    public function applies(DashboardContext $context): bool
    {
        return $context->seesAll();
    }

    public function size(DashboardContext $context): string
    {
        return 'half';
    }

    public function data(DashboardContext $context): array
    {
        $firstWeek = $context->today->startOfWeek()->subWeeks(self::WEEKS - 1);

        $counts = $context->bookings()
            ->where('created_at', '>=', $firstWeek)
            ->get(['id', 'created_at'])
            ->groupBy(fn (Booking $b) => $b->created_at->startOfWeek()->toDateString())
            ->map->count();

        $weeks = [];

        for ($i = 0; $i < self::WEEKS; $i++) {
            $week = $firstWeek->addWeeks($i)->toDateString();
            $weeks[] = ['week' => $week, 'count' => (int) ($counts[$week] ?? 0)];
        }

        return ['weeks' => $weeks, 'total' => array_sum(array_column($weeks, 'count'))];
    }
}

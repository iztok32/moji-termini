<?php

namespace App\Dashboard\Widgets;

use App\Dashboard\DashboardContext;
use App\Dashboard\Widget;
use App\Enums\BookingStatus;

/**
 * Ploščice: danes, čaka na potrditev, naslednjih 7 dni in (kdor vidi vse) prihodki ta mesec.
 */
class Stats extends Widget
{
    /** Statusi, ki štejejo v prihodke (odpovedane, zavrnjene in neprihodi ne). */
    private const PAID = ['pending', 'confirmed', 'completed'];

    public function key(): string
    {
        return 'stats';
    }

    public function applies(DashboardContext $context): bool
    {
        return $context->allows('bookings.view');
    }

    public function data(DashboardContext $context): array
    {
        $today = $context->today;
        $tomorrow = $today->addDay();

        $todayQuery = $context->bookings()
            ->whereIn('status', BookingStatus::OCCUPYING)
            ->where('starts_at', '>=', $today)
            ->where('starts_at', '<', $tomorrow);

        $data = [
            'today' => (clone $todayQuery)->count(),
            'today_remaining' => (clone $todayQuery)->active()->where('starts_at', '>=', $context->now)->count(),
            'pending' => $context->bookings()
                ->where('status', BookingStatus::Pending->value)
                ->where('ends_at', '>=', $context->now)
                ->count(),
            'week' => $context->bookings()->active()
                ->where('starts_at', '>=', $tomorrow)
                ->where('starts_at', '<', $tomorrow->addDays(7))
                ->count(),
            'revenue' => null,
        ];

        if ($context->seesAll()) {
            $month = $today->startOfMonth();
            $revenue = fn ($from, $to) => (float) $context->bookings()
                ->whereIn('status', self::PAID)
                ->where('starts_at', '>=', $from)
                ->where('starts_at', '<', $to)
                ->sum('total_price');

            // Enako obdobje: od 1. dne do vključno danes in enako število dni prejšnjega meseca
            // (31. marec se primerja s februarjem do konca meseca)
            $previousMonth = $month->subMonth();
            $previousEnd = $previousMonth->addDays(min($today->day, $previousMonth->daysInMonth));
            $current = $revenue($month, $today->addDay());
            $previous = $revenue($previousMonth, $previousEnd);

            // Podjetja brez cen (npr. brezplačne vadbe) ploščice ne potrebujejo
            if ($current > 0 || $previous > 0) {
                $data['revenue'] = [
                    'current' => round($current, 2),
                    'previous' => round($previous, 2),
                    'from' => $month->toDateString(),
                    'to' => $today->toDateString(),
                    'previous_from' => $previousMonth->toDateString(),
                    'previous_to' => $previousEnd->subDay()->toDateString(),
                ];
            }
        }

        return $data;
    }
}

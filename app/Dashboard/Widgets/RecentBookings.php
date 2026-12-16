<?php

namespace App\Dashboard\Widgets;

use App\Dashboard\DashboardContext;
use App\Dashboard\Widget;
use App\Models\Booking;
use App\Support\BookingPresenter;

/**
 * Zadnje spremembe: nove rezervacije, potrditve in odpovedi.
 */
class RecentBookings extends Widget
{
    private const LIMIT = 8;

    public function key(): string
    {
        return 'recent';
    }

    public function applies(DashboardContext $context): bool
    {
        return $context->allows('bookings.view');
    }

    public function size(DashboardContext $context): string
    {
        return 'half';
    }

    public function data(DashboardContext $context): array
    {
        return [
            'items' => $context->bookings()
                ->with(['type', 'resource', 'service', 'timeslot'])
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->limit(self::LIMIT)
                ->get()
                ->map(fn (Booking $b) => BookingPresenter::booking($b) + [
                    'updated_at' => $b->updated_at?->format('Y-m-d\TH:i'),
                ])
                ->values(),
        ];
    }
}

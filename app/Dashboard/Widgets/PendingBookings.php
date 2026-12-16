<?php

namespace App\Dashboard\Widgets;

use App\Dashboard\DashboardContext;
use App\Dashboard\Widget;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ResourceType;
use App\Support\BookingPresenter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rezervacije, ki čakajo na potrditev: potrdi ali zavrni neposredno s plošče.
 * Prikaže se, ko kaj čaka ali ko ima podjetje ponudbo s potrjevanjem.
 */
class PendingBookings extends Widget
{
    private const LIMIT = 8;

    public function key(): string
    {
        return 'pending';
    }

    public function applies(DashboardContext $context): bool
    {
        if (! $context->allows('bookings.view')) {
            return false;
        }

        return $context->types()->contains(fn (ResourceType $t) => $t->requires_approval)
            || $this->query($context)->exists();
    }

    public function size(DashboardContext $context): string
    {
        return 'half';
    }

    public function data(DashboardContext $context): array
    {
        $query = $this->query($context);

        return [
            'total' => (clone $query)->count(),
            'items' => $query
                ->with(['type', 'resource', 'service', 'timeslot'])
                ->orderBy('starts_at')
                ->limit(self::LIMIT)
                ->get()
                ->map(fn (Booking $b) => BookingPresenter::booking($b))
                ->values(),
            'can_edit' => $context->allows('bookings.edit'),
        ];
    }

    /**
     * @return Builder<Booking>
     */
    private function query(DashboardContext $context)
    {
        return $context->bookings()
            ->where('status', BookingStatus::Pending->value)
            ->where('ends_at', '>=', $context->now);
    }
}

<?php

namespace App\Dashboard\Widgets;

use App\Dashboard\DashboardContext;
use App\Dashboard\Widget;
use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Resource;
use App\Models\ResourceType;
use Illuminate\Support\Collection;

/**
 * Nočitve in najem po dnevih (apartmaji, sobe, avtomobili): prihodi in odhodi danes in jutri,
 * zasedenost nocoj in pregled zasedenosti po virih za 14 dni.
 */
class Stays extends Widget
{
    private const DAYS = 14;

    public function key(): string
    {
        return 'stays';
    }

    public function applies(DashboardContext $context): bool
    {
        return $context->allows('bookings.view') && $context->hasMode(BookingMode::Nightly);
    }

    public function data(DashboardContext $context): array
    {
        $types = $context->typesOf(BookingMode::Nightly);
        $today = $context->today;
        $end = $today->addDays(self::DAYS);

        /** @var Collection<int, Booking> $bookings */
        $bookings = $context->bookings()
            ->with('resource:id,name')
            ->whereIn('resource_type_id', $types->pluck('id'))
            ->whereIn('status', BookingStatus::OCCUPYING)
            // Z včerajšnjim dnem, da so med odhodi tudi tisti, ki odidejo danes
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>=', $today)
            ->orderBy('starts_at')
            ->get();

        $resources = Resource::query()
            ->active()
            ->whereIn('resource_type_id', $types->pluck('id'))
            ->when(! $context->seesAll(), fn ($q) => $q->where('user_id', $context->actor->user->id))
            ->orderBy('resource_type_id')->orderBy('display_order')->orderBy('name')
            ->get(['id', 'name', 'color', 'resource_type_id']);

        $date = fn ($value) => $value->toDateString();
        $todayDate = $today->toDateString();
        $tomorrowDate = $today->addDay()->toDateString();
        $active = $bookings->filter(fn (Booking $b) => in_array($b->status->value, ['pending', 'confirmed', 'completed'], true));

        $list = fn (Collection $items) => $items->map(fn (Booking $b) => [
            'id' => $b->id,
            'reference' => $b->reference,
            'customer_name' => $b->customer_name,
            'resource' => $b->resource?->name,
            'guests' => $b->quantity,
            'starts_at' => $date($b->starts_at),
            'ends_at' => $date($b->ends_at),
            'status' => $b->status->value,
        ])->values()->all();

        // Nocoj zasedeno: noč tega dne pokriva rezervacija
        $tonight = $active->filter(fn (Booking $b) => $date($b->starts_at) <= $todayDate && $date($b->ends_at) > $todayDate);

        return [
            'counts_days' => $types->every(fn (ResourceType $t) => $t->countsDays()),
            'from' => $todayDate,
            'days' => self::DAYS,
            'arrivals' => [
                'today' => $list($active->filter(fn (Booking $b) => $date($b->starts_at) === $todayDate)),
                'tomorrow' => $list($active->filter(fn (Booking $b) => $date($b->starts_at) === $tomorrowDate)),
            ],
            'departures' => [
                'today' => $list($active->filter(fn (Booking $b) => $date($b->ends_at) === $todayDate)),
                'tomorrow' => $list($active->filter(fn (Booking $b) => $date($b->ends_at) === $tomorrowDate)),
            ],
            'occupied_tonight' => $tonight->pluck('resource_id')->filter()->unique()->count(),
            'guests_tonight' => (int) $tonight->sum('quantity'),
            'resources' => $resources->map(fn (Resource $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'color' => $r->color,
                'stays' => $bookings
                    ->where('resource_id', $r->id)
                    ->filter(fn (Booking $b) => $date($b->ends_at) > $todayDate)
                    ->map(fn (Booking $b) => [
                        'id' => $b->id,
                        'reference' => $b->reference,
                        'starts_at' => $date($b->starts_at),
                        'ends_at' => $date($b->ends_at),
                        'customer_name' => $b->customer_name,
                        'status' => $b->status->value,
                    ])->values()->all(),
            ])->values()->all(),
        ];
    }
}

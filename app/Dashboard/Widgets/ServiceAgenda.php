<?php

namespace App\Dashboard\Widgets;

use App\Dashboard\DashboardContext;
use App\Dashboard\Widget;
use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Resource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Storitve (frizer, fizioterapija …): današnji urnik po izvajalcih. Če danes ni ničesar več,
 * pokaže naslednji dan z rezervacijami.
 */
class ServiceAgenda extends Widget
{
    public function key(): string
    {
        return 'agenda';
    }

    public function applies(DashboardContext $context): bool
    {
        return $context->allows('bookings.view') && $context->hasMode(BookingMode::Service);
    }

    public function data(DashboardContext $context): array
    {
        $typeIds = $context->typesOf(BookingMode::Service)->pluck('id');
        $base = fn () => $context->bookings()
            ->whereIn('resource_type_id', $typeIds)
            ->whereIn('status', BookingStatus::OCCUPYING);

        $day = $context->today;

        // Danes ni nič več na sporedu: pokaži naslednji dan z rezervacijami (največ 14 dni naprej)
        if (! $base()->active()->where('starts_at', '>=', $context->now)->where('starts_at', '<', $day->addDay())->exists()) {
            $next = $base()->active()
                ->where('starts_at', '>=', $day->addDay())
                ->where('starts_at', '<', $day->addDays(15))
                ->min('starts_at');

            if ($next !== null) {
                $day = CarbonImmutable::parse($next)->startOfDay();
            }
        }

        /** @var Collection<int, Booking> $bookings */
        $bookings = $base()
            ->with(['service:id,name', 'resource:id,name,color'])
            ->where('starts_at', '>=', $day)
            ->where('starts_at', '<', $day->addDay())
            ->orderBy('starts_at')
            ->get();

        // Izvajalci: kdor vidi vse, vse aktivne vire; sicer samo svoje
        $resources = Resource::query()
            ->active()
            ->whereIn('resource_type_id', $typeIds)
            ->when(! $context->seesAll(), fn ($q) => $q->where('user_id', $context->actor->user->id))
            ->orderBy('display_order')->orderBy('name')
            ->get(['id', 'name', 'color']);

        $columns = $resources->map(fn (Resource $r) => [
            'id' => $r->id,
            'name' => $r->name,
            'color' => $r->color,
            'items' => $this->items($bookings->where('resource_id', $r->id)),
        ])->values()->all();

        $unassigned = $bookings->whereNull('resource_id');

        if ($unassigned->isNotEmpty()) {
            $columns[] = ['id' => null, 'name' => __('Brez izvajalca'), 'color' => null, 'items' => $this->items($unassigned)];
        }

        return [
            'date' => $day->toDateString(),
            'is_today' => $day->equalTo($context->today),
            'now' => $context->now->format('Y-m-d\TH:i'),
            'total' => $bookings->count(),
            'columns' => $columns,
        ];
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return list<array<string, mixed>>
     */
    private function items(Collection $bookings): array
    {
        return $bookings->map(fn (Booking $b) => [
            'id' => $b->id,
            'reference' => $b->reference,
            'starts_at' => $b->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $b->ends_at->format('Y-m-d\TH:i'),
            'service' => $b->service?->name,
            'customer_name' => $b->customer_name,
            'status' => $b->status->value,
            'status_label' => $b->status->label(),
        ])->values()->all();
    }
}

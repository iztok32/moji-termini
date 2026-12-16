<?php

namespace App\Dashboard\Widgets;

use App\Dashboard\DashboardContext;
use App\Dashboard\Widget;
use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Resource;
use App\Models\WorkingHour;
use App\Services\Booking\Availability;
use Illuminate\Support\Carbon;

/**
 * Urni najem (igrišča, dvorane): zasedenost po urah za naslednjih 7 dni kot toplotna karta.
 * Vrednost celice je delež zasedenih virov v uri; zunaj delovnega časa je celica zaprta.
 */
class HourlyUsage extends Widget
{
    private const DAYS = 7;

    public function __construct(private Availability $availability) {}

    public function key(): string
    {
        return 'hourly';
    }

    public function applies(DashboardContext $context): bool
    {
        return $context->allows('bookings.view') && $context->hasMode(BookingMode::Hourly);
    }

    public function data(DashboardContext $context): array
    {
        $typeIds = $context->typesOf(BookingMode::Hourly)->pluck('id');
        $from = Carbon::instance($context->today);
        $to = $from->copy()->addDays(self::DAYS);

        $resources = Resource::query()
            ->active()
            ->whereIn('resource_type_id', $typeIds)
            ->when(! $context->seesAll(), fn ($q) => $q->where('user_id', $context->actor->user->id))
            ->get();
        $hours = WorkingHour::query()->whereIn('resource_type_id', $typeIds)->get();

        $bookings = $context->bookings()
            ->whereIn('resource_id', $resources->pluck('id'))
            ->whereIn('status', BookingStatus::OCCUPYING)
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get(['id', 'resource_id', 'starts_at', 'ends_at']);

        // Razpon ur: od najzgodnejšega začetka do najkasnejšega konca delovnega časa
        $first = $hours->isEmpty() ? 8 : (int) substr((string) $hours->min('start_time'), 0, 2);
        $lastTime = (string) ($hours->max('end_time') ?? '22:00');
        $last = (int) substr($lastTime, 0, 2) + ((int) substr($lastTime, 3, 2) > 0 ? 1 : 0);
        $last = max($first + 1, min(24, $last));

        $days = [];

        for ($day = $from->copy(); $day->lt($to); $day->addDay()) {
            // Za vsak vir intervali odprtosti tega dne
            $open = $resources->mapWithKeys(fn (Resource $r) => [
                $r->id => array_map(
                    fn (array $w) => [$w[0]->getTimestamp(), $w[1]->getTimestamp()],
                    $this->availability->windows($r, $day->copy(), $hours->where('resource_type_id', $r->resource_type_id)),
                ),
            ]);

            $cells = [];

            for ($hour = $first; $hour < $last; $hour++) {
                $start = $day->copy()->setTime($hour, 0)->getTimestamp();
                $end = $start + 3600;
                $openResources = 0;
                $busy = 0;

                foreach ($resources as $resource) {
                    $isOpen = collect($open[$resource->id])->contains(fn (array $w) => $w[0] < $end && $w[1] > $start);

                    if (! $isOpen) {
                        continue;
                    }

                    $openResources++;

                    foreach ($bookings->where('resource_id', $resource->id) as $b) {
                        /** @var Booking $b */
                        $busy += max(0, min($end, $b->ends_at->getTimestamp()) - max($start, $b->starts_at->getTimestamp()));
                    }
                }

                $cells[] = $openResources === 0
                    ? null
                    : round(min(1, $busy / (3600 * $openResources)), 2);
            }

            $days[] = ['date' => $day->toDateString(), 'cells' => $cells];
        }

        $openCells = collect($days)->flatMap(fn (array $d) => $d['cells'])->filter(fn ($c) => $c !== null);

        return [
            'first_hour' => $first,
            'days' => $days,
            'resources' => $resources->count(),
            'average' => $openCells->isEmpty() ? null : round($openCells->avg(), 2),
        ];
    }
}

<?php

namespace App\Services\Booking;

use App\Enums\BookingMode;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Resource;
use App\Models\Timeslot;
use App\Models\WorkingHour;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Zasedenost virov po dnevih (za koledar).
 *
 * - Odprto: minute delovnega časa vira tisti dan brez zaprtij, pomnožene s kapaciteto vira.
 * - Zasedeno: minute aktivnih rezervacij v tem dnevu × količina (največ toliko, kot je odprto).
 * - Nočitve: dan šteje 24 ur; zaseden je, če rezervacija pokriva noč tega dne.
 * - Termini (skupinske vadbe): mesta vseh terminov tipa tisti dan in prijave nanje (brez vira).
 */
final class Occupancy
{
    public function __construct(private Availability $availability) {}

    /**
     * @param  Collection<int, \App\Models\Resource>  $resources  vključno z naloženim tipom
     * @param  Collection<int, Booking>  $bookings  rezervacije v obdobju, ki zasedajo čas
     * @param  Collection<int, Closure>  $closures  zaprtja v obdobju
     * @param  Collection<int, WorkingHour>  $hours  delovni čas tipov teh virov
     * @param  Collection<int, Timeslot>  $timeslots  aktivni termini tipov, ki se štejejo po mestih
     * @param  list<Carbon>  $days
     * @return array<string, list<array{key: string, resource_id: int|null, type_id: int|null, count: int, booked: int, open: int}>>
     */
    public function byDay(Collection $resources, Collection $bookings, Collection $closures, Collection $hours, Collection $timeslots, array $days): array
    {
        $bookingsByResource = $bookings->whereNotNull('resource_id')->groupBy('resource_id');
        $hoursByType = $hours->groupBy('resource_type_id');
        $result = [];

        foreach ($days as $day) {
            $dayStart = $day->copy()->startOfDay();
            $dayEnd = $dayStart->copy()->addDay();
            $date = $dayStart->toDateString();
            $result[$date] = [];

            foreach ($resources as $resource) {
                $capacity = max(1, $resource->capacity);
                /** @var Collection<int, Booking> $own */
                $own = ($bookingsByResource->get($resource->id) ?? collect())
                    ->filter(fn (Booking $b) => $b->starts_at->lt($dayEnd) && $b->ends_at->gt($dayStart));
                $closed = array_values($closures
                    ->filter(fn (Closure $c) => self::appliesTo($c, $resource))
                    ->map(fn (Closure $c) => [$c->starts_at->getTimestamp(), $c->ends_at->getTimestamp()])
                    ->all());

                if ($resource->type?->booking_mode === BookingMode::Nightly) {
                    $open = self::minutes([[$dayStart->getTimestamp(), $dayEnd->getTimestamp()]], $closed) * $capacity;
                    $nights = (int) $own
                        ->filter(fn (Booking $b) => $b->starts_at->toDateString() <= $date && $b->ends_at->toDateString() > $date)
                        ->sum('quantity');
                    $booked = $nights * 1440;
                } else {
                    $windows = array_map(
                        fn (array $w) => [$w[0]->getTimestamp(), $w[1]->getTimestamp()],
                        $this->availability->windows($resource, $dayStart, $hoursByType->get($resource->resource_type_id) ?? collect()),
                    );
                    $open = self::minutes($windows, $closed) * $capacity;
                    $booked = 0;

                    foreach ($own as $b) {
                        $from = max($b->starts_at->getTimestamp(), $dayStart->getTimestamp());
                        $to = min($b->ends_at->getTimestamp(), $dayEnd->getTimestamp());
                        $booked += intdiv(max(0, $to - $from), 60) * max(1, $b->quantity);
                    }
                }

                $result[$date][] = [
                    'key' => 'r'.$resource->id,
                    'resource_id' => $resource->id,
                    'type_id' => null,
                    'count' => $own->count(),
                    'booked' => min($booked, $open),
                    'open' => $open,
                ];
            }

            foreach (collect($this->sessions($timeslots, $bookings, $closures, $dayStart))->groupBy('type_id') as $typeId => $sessions) {
                $result[$date][] = [
                    'key' => 't'.$typeId,
                    'resource_id' => null,
                    'type_id' => (int) $typeId,
                    'count' => (int) $sessions->sum('count'),
                    // Termini brez omejitve mest se ne štejejo v delež
                    'booked' => (int) $sessions->whereNotNull('capacity')->sum('booked'),
                    'open' => (int) $sessions->sum('capacity'),
                ];
            }
        }

        return $result;
    }

    /**
     * Izvedbe terminov v dnevu (brez zaprtih) s številom prijav in zasedenih mest.
     *
     * @param  Collection<int, Timeslot>  $timeslots
     * @param  Collection<int, Booking>  $bookings
     * @param  Collection<int, Closure>  $closures
     * @return list<array{key: string, timeslot_id: int, type_id: int, name: string, starts_at: string, ends_at: string, capacity: int|null, booked: int, count: int}>
     */
    public function sessions(Collection $timeslots, Collection $bookings, Collection $closures, Carbon $day): array
    {
        $date = $day->toDateString();
        $sessions = [];

        foreach ($timeslots as $timeslot) {
            if (! $timeslot->occursOn($date)) {
                continue;
            }

            $start = Carbon::parse($date.' '.$timeslot->start_time);
            $end = Carbon::parse($date.' '.$timeslot->end_time);
            $closed = $closures->contains(fn (Closure $c) => $c->resource_id === null
                && ($c->resource_type_id === null || $c->resource_type_id === $timeslot->resource_type_id)
                && $c->starts_at->lt($end) && $c->ends_at->gt($start));

            if ($closed) {
                continue;
            }

            $own = $bookings->filter(fn (Booking $b) => $b->timeslot_id === $timeslot->id && $b->starts_at->toDateString() === $date);

            $sessions[] = [
                'key' => $timeslot->id.'-'.$date,
                'timeslot_id' => $timeslot->id,
                'type_id' => $timeslot->resource_type_id,
                'name' => $timeslot->name,
                'starts_at' => $start->format('Y-m-d\TH:i'),
                'ends_at' => $end->format('Y-m-d\TH:i'),
                'capacity' => $timeslot->capacity,
                'booked' => (int) $own->sum(fn (Booking $b) => max(1, $b->quantity)),
                'count' => $own->count(),
            ];
        }

        return $sessions;
    }

    /**
     * Delovni čas vira za dan kot ["HH:MM", "HH:MM"]; nočitve so odprte ves dan.
     *
     * @param  Collection<int, WorkingHour>  $hours
     * @return list<array{0: string, 1: string}>
     */
    public function windows(Resource $resource, Carbon $day, Collection $hours): array
    {
        if ($resource->type?->booking_mode === BookingMode::Nightly) {
            return [['00:00', '24:00']];
        }

        return array_map(
            fn (array $w) => [$w[0]->format('H:i'), $w[1]->format('H:i')],
            $this->availability->windows($resource, $day->copy()->startOfDay(), $hours->where('resource_type_id', $resource->resource_type_id)),
        );
    }

    /**
     * Zaprtje vira, njegovega tipa ali celotnega podjetja.
     */
    public static function appliesTo(Closure $closure, Resource $resource): bool
    {
        if ($closure->resource_id !== null) {
            return $closure->resource_id === $resource->id;
        }

        return $closure->resource_type_id === null || $closure->resource_type_id === $resource->resource_type_id;
    }

    /**
     * Minute intervalov brez delov, ki jih pokrivajo zaprtja.
     *
     * @param  list<array{0: int, 1: int}>  $windows
     * @param  list<array{0: int, 1: int}>  $closed
     */
    private static function minutes(array $windows, array $closed): int
    {
        $total = 0;

        foreach ($windows as [$start, $end]) {
            $cuts = [];
            foreach ($closed as [$from, $to]) {
                if (min($end, $to) > max($start, $from)) {
                    $cuts[] = [max($start, $from), min($end, $to)];
                }
            }
            usort($cuts, fn (array $a, array $b) => $a[0] <=> $b[0]);

            $covered = 0;
            $cursor = $start;
            foreach ($cuts as [$from, $to]) {
                $from = max($from, $cursor);
                if ($to > $from) {
                    $covered += $to - $from;
                    $cursor = $to;
                }
            }

            $total += $end - $start - $covered;
        }

        return intdiv(max(0, $total), 60);
    }
}

<?php

namespace App\Services\Booking\Modes;

use App\Enums\ResourceSelection;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\Timeslot;
use App\Services\Booking\Availability;
use App\Services\Booking\BookingDraft;
use App\Services\Booking\BookingException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Termini s kapaciteto: stranka izbere termin na določen dan (in po potrebi vir, npr. konja).
 */
class TimeslotHandler implements BookingModeHandler
{
    public function __construct(private Availability $availability) {}

    public function rules(ResourceType $type): array
    {
        return [
            'timeslot_id' => 'required|integer',
            'date' => 'required|date_format:Y-m-d',
            'resource_id' => 'nullable|integer',
            'quantity' => 'nullable|integer|min:1|max:'.max(1, $type->max_quantity_per_booking),
        ];
    }

    public function availabilityRules(): array
    {
        return [
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
        ];
    }

    public function availability(ResourceType $type, array $query, bool $privileged): array
    {
        $days = $this->availability->days(Carbon::parse($query['from']), Carbon::parse($query['to']));
        if (! $days) {
            return ['occurrences' => []];
        }

        $from = $days[0]->copy();
        $to = end($days)->copy()->endOfDay();

        $timeslots = $this->timeslots($type)
            ->with(['resources:id', 'staff:id,name'])
            ->active()
            ->orderBy('start_time')
            ->orderBy('display_order')
            ->get();

        $allResources = $this->availability->eligibleResources($type);
        $resourceIds = Availability::ids($allResources);

        $taken = Booking::withoutGlobalScope('company')
            ->active()
            ->whereIn('timeslot_id', $timeslots->pluck('id'))
            ->whereBetween('starts_at', [$from, $to])
            ->get(['id', 'timeslot_id', 'starts_at', 'quantity']);

        $resourceBookings = $this->availability->bookings($resourceIds, $from, $to);
        $closures = $this->availability->closures($type, $resourceIds, $from, $to);

        $occurrences = [];
        foreach ($days as $day) {
            foreach ($timeslots as $slot) {
                if (! $slot->occursOn($day)) {
                    continue;
                }

                $start = $slot->startsAtOn($day);
                $end = $slot->endsAtOn($day);

                $booked = (int) $taken
                    ->filter(fn (Booking $b) => $b->timeslot_id === $slot->id && $b->starts_at->eq($start))
                    ->sum('quantity');
                $remaining = $slot->capacity ? max(0, $slot->capacity - $booked) : null;

                $status = match (true) {
                    $this->availability->isClosed($closures, null, $start, $end) => 'closed',
                    $start->lt(now()) => 'past',
                    ! $privileged && ! $this->availability->withinAdvanceWindow($type, $start) => 'unavailable',
                    $remaining === 0 => 'full',
                    default => 'open',
                };

                $occurrence = [
                    'key' => $slot->id.'@'.$day->toDateString(),
                    'timeslot_id' => $slot->id,
                    'name' => $slot->name,
                    'description' => $slot->description,
                    'date' => $day->toDateString(),
                    'start' => $start->format('H:i'),
                    'end' => $end->format('H:i'),
                    'capacity' => $slot->capacity,
                    'booked' => $booked,
                    'remaining' => $remaining,
                    'price' => Availability::price($slot->price),
                    'status' => $status,
                    'staff' => $slot->staff->pluck('name')->all(),
                ];

                if ($type->resource_selection === ResourceSelection::Customer || $privileged) {
                    $occurrence['resources'] = $this->resourcesFor($slot, $allResources)
                        ->map(fn (Resource $r) => [
                            'id' => $r->id,
                            'name' => $r->name,
                            'available' => ! $this->availability->isClosed($closures, $r->id, $start, $end)
                                && $this->availability->hasRoom($resourceBookings, $r, $start, $end),
                        ])->values()->all();
                }

                $occurrences[] = $occurrence;
            }
        }

        return ['occurrences' => $occurrences];
    }

    public function draft(ResourceType $type, array $input, bool $privileged, ?Booking $ignore = null): BookingDraft
    {
        $slot = $this->timeslots($type)->with('resources:id')->find((int) $input['timeslot_id']);

        if (! $slot || ! $slot->occursOn($input['date'])) {
            throw new BookingException('timeslot_id', __('Termin na izbrani dan ne poteka.'));
        }

        $start = $slot->startsAtOn($input['date']);
        $end = $slot->endsAtOn($input['date']);
        $quantity = (int) ($input['quantity'] ?? 1);

        if (! $privileged && ($error = $this->availability->advanceWindowError($type, $start))) {
            throw new BookingException('date', $error);
        }

        if ($slot->capacity) {
            $booked = (int) Booking::withoutGlobalScope('company')
                ->active()
                ->where('timeslot_id', $slot->id)
                ->where('starts_at', $start)
                ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))
                ->sum('quantity');

            if ($booked + $quantity > $slot->capacity) {
                throw new BookingException('timeslot_id', $booked >= $slot->capacity
                    ? __('Termin je zaseden.')
                    : __('Prostih mest: :count.', ['count' => $slot->capacity - $booked]));
            }
        }

        $candidates = $this->resourcesFor($slot, $this->availability->eligibleResources($type));
        $closures = $this->availability->closures($type, Availability::ids($candidates), $start, $end);

        if ($this->availability->isClosed($closures, null, $start, $end)) {
            throw new BookingException('date', __('Ob izbranem času je zaprto.'));
        }

        $requested = isset($input['resource_id']) ? (int) $input['resource_id'] : null;
        $resourceId = $this->pickResource($type, $candidates, $closures, $requested, $start, $end, $ignore);

        return new BookingDraft(
            startsAt: $start,
            endsAt: $end,
            resourceId: $resourceId,
            timeslotId: $slot->id,
            quantity: $quantity,
            totalPrice: $slot->price !== null ? round((float) $slot->price * $quantity, 2) : null,
        );
    }

    /**
     * @return Builder<Timeslot>
     */
    private function timeslots(ResourceType $type): Builder
    {
        return Timeslot::withoutGlobalScope('company')->where('resource_type_id', $type->id);
    }

    /**
     * Viri termina; brez omejitve vsi aktivni viri tipa.
     *
     * @param  Collection<int, \App\Models\Resource>  $all
     * @return Collection<int, \App\Models\Resource>
     */
    private function resourcesFor(Timeslot $slot, Collection $all): Collection
    {
        $allowed = $slot->resources->pluck('id');

        return $allowed->isEmpty() ? $all : $all->whereIn('id', $allowed)->values();
    }

    /**
     * @param  Collection<int, \App\Models\Resource>  $candidates
     * @param  Collection<int, Closure>  $closures
     */
    private function pickResource(ResourceType $type, Collection $candidates, Collection $closures, ?int $requested, Carbon $start, Carbon $end, ?Booking $ignore): ?int
    {
        $label = mb_strtolower($type->resourceLabel());

        $isFree = function (Resource $r) use ($closures, $start, $end, $ignore) {
            $bookings = $this->availability->bookings([$r->id], $start, $end, $ignore);

            return ! $this->availability->isClosed($closures, $r->id, $start, $end)
                && $this->availability->hasRoom($bookings, $r, $start, $end);
        };

        if ($requested) {
            $resource = $candidates->firstWhere('id', $requested);
            if (! $resource || ! $isFree($resource)) {
                throw new BookingException('resource_id', __('Izbrani vir (:label) ob tem času ni prost.', ['label' => $label]));
            }

            return $resource->id;
        }

        // Vir izbere stranka: obvezna izbira, če tip vire sploh ima
        if ($type->resource_selection === ResourceSelection::Customer && $candidates->isNotEmpty()) {
            throw new BookingException('resource_id', __('Izberite: :label.', ['label' => $label]));
        }

        // Samodejna dodelitev prvega prostega vira (pri "staff" dodeli osebje kasneje)
        if ($type->resource_selection === ResourceSelection::Auto && $candidates->isNotEmpty()) {
            $free = $candidates->first($isFree);
            if (! $free) {
                throw new BookingException('timeslot_id', __('Ob tem času ni prostega vira (:label).', ['label' => $label]));
            }

            return $free->id;
        }

        return null;
    }
}

<?php

namespace App\Dashboard\Widgets;

use App\Dashboard\DashboardContext;
use App\Dashboard\Widget;
use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\ResourceType;
use App\Models\Timeslot;
use App\Services\Booking\Occupancy;
use Illuminate\Support\Carbon;

/**
 * Termini (skupinske vadbe, jahanje): naslednje izvedbe s polnostjo (prijave / mesta).
 * Kdor ne vidi vseh rezervacij, vidi samo termine, ki jih vodi.
 */
class Sessions extends Widget
{
    private const DAYS = 7;

    private const LIMIT = 10;

    public function __construct(private Occupancy $occupancy) {}

    public function key(): string
    {
        return 'sessions';
    }

    public function applies(DashboardContext $context): bool
    {
        return $context->allows('bookings.view') && $context->hasMode(BookingMode::Timeslot);
    }

    public function data(DashboardContext $context): array
    {
        $types = $context->typesOf(BookingMode::Timeslot);
        $from = Carbon::instance($context->today);
        $to = $from->copy()->addDays(self::DAYS);

        $timeslots = Timeslot::query()
            ->whereIn('resource_type_id', $types->pluck('id'))
            ->where('is_active', true)
            ->when(! $context->seesAll(), fn ($q) => $q->whereHas('staff', fn ($s) => $s->where('users.id', $context->actor->user->id)))
            ->orderBy('start_time')
            ->get();

        $bookings = Booking::query()
            ->whereIn('timeslot_id', $timeslots->pluck('id'))
            ->whereIn('status', BookingStatus::ACTIVE)
            ->where('starts_at', '>=', $from)
            ->where('starts_at', '<', $to)
            ->get();

        $closures = Closure::query()->where('starts_at', '<', $to)->where('ends_at', '>', $from)->get();
        $names = $types->mapWithKeys(fn (ResourceType $t) => [$t->id => $t->name]);
        $now = $context->now->format('Y-m-d\TH:i');
        $sessions = [];

        for ($day = $from->copy(); $day->lt($to) && count($sessions) < self::LIMIT; $day->addDay()) {
            foreach ($this->occupancy->sessions($timeslots, $bookings, $closures, $day) as $session) {
                if ($session['ends_at'] <= $now) {
                    continue;
                }

                $sessions[] = $session + ['type_name' => $names[$session['type_id']] ?? ''];
            }
        }

        usort($sessions, fn (array $a, array $b) => $a['starts_at'] <=> $b['starts_at']);

        return [
            'now' => $now,
            'items' => array_slice($sessions, 0, self::LIMIT),
        ];
    }
}

<?php

namespace App\Http\Controllers\Company;

use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\Timeslot;
use App\Models\WorkingHour;
use App\Services\Booking\Occupancy;
use App\Support\BookingPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Koledar zasedenosti: dan (viri × ure), teden (dnevi × rezervacije), mesec (zasedenost po dnevih)
 * ali časovnica po virih za dva tedna.
 */
class CalendarController extends Controller
{
    public function index(Request $request, Occupancy $occupancy): Response
    {
        $validated = $request->validate([
            'type' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'view' => ['nullable', 'in:day,week,month,timeline'],
        ]);

        $context = $this->actor($request);
        $view = $validated['view'] ?? 'week';
        $date = Carbon::parse($validated['date'] ?? today()->toDateString())->startOfDay();
        // Mesec: cele tedne od ponedeljka pred prvim do nedelje po zadnjem dnevu meseca
        [$from, $to] = match ($view) {
            'day' => [$date->copy(), $date->copy()->addDay()],
            'month' => [$date->copy()->startOfMonth()->startOfWeek(), $date->copy()->endOfMonth()->endOfWeek()->addDay()->startOfDay()],
            'timeline' => [$date->copy(), $date->copy()->addDays(14)],
            default => [$date->copy()->startOfWeek(), $date->copy()->startOfWeek()->addDays(7)],
        };

        $types = ResourceType::query()->ordered()->get();
        $type = isset($validated['type']) ? $types->firstWhere('id', (int) $validated['type']) : null;

        $bookings = Booking::query()
            ->visibleTo($context)
            ->with(['type', 'resource', 'service', 'timeslot'])
            ->whereIn('status', BookingStatus::OCCUPYING)
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->when($type, fn ($q) => $q->where('resource_type_id', $type->id))
            ->orderBy('starts_at')
            ->get();

        // Kdor vidi samo svoje rezervacije, v časovnici vidi samo svoje vire
        $resources = Resource::query()
            ->with('type:id,name,booking_mode')
            ->active()
            ->when($type, fn ($q) => $q->where('resource_type_id', $type->id))
            ->when(! $context->allows('bookings.view_all'), fn ($q) => $q->where('user_id', $context->user->id))
            ->orderBy('resource_type_id')->orderBy('display_order')->orderBy('name')
            ->get();

        $closures = Closure::query()
            ->with(['resource:id,name', 'type:id,name'])
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->when($type, fn ($q) => $q->where(fn ($q) => $q->whereNull('resource_type_id')->orWhere('resource_type_id', $type->id)))
            ->orderBy('starts_at')
            ->get();

        // Zasedenost virov za dnevni in mesečni pogled
        $withOccupancy = in_array($view, ['day', 'month'], true);
        $hours = $withOccupancy
            ? WorkingHour::query()->whereIn('resource_type_id', $resources->pluck('resource_type_id')->unique()->values())->get()
            : collect();
        // Termini se štejejo po mestih; vidi jih, kdor vidi vse rezervacije
        $timeslots = $withOccupancy && $context->allows('bookings.view_all')
            ? Timeslot::query()
                ->whereIn('resource_type_id', $types
                    ->filter(fn (ResourceType $t) => $t->booking_mode === BookingMode::Timeslot && (! $type || $t->id === $type->id))
                    ->pluck('id'))
                ->where('is_active', true)
                ->orderBy('start_time')
                ->get()
            : collect();
        $days = [];
        for ($day = $from->copy(); $day->lt($to); $day = $day->copy()->addDay()) {
            $days[] = $day;
        }

        return Inertia::render('company/bookings/calendar', [
            'view' => $view,
            'from' => $from->toDateString(),
            'to' => $to->copy()->subDay()->toDateString(),
            'date' => $date->toDateString(),
            'type_id' => $type?->id,
            'types' => $types->map(fn (ResourceType $t) => ['id' => $t->id, 'name' => $t->name, 'color' => $t->color, 'booking_mode' => $t->booking_mode->value])->values(),
            'bookings' => $bookings->map(fn (Booking $b) => BookingPresenter::booking($b, true))->values(),
            'resources' => $resources->map(fn (Resource $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'color' => $r->color,
                'type_id' => $r->resource_type_id,
                'type' => $r->type?->name,
                'capacity' => max(1, $r->capacity),
                // Delovni čas za dnevni pogled (nedelovni čas je osenčen)
                'windows' => $view === 'day' ? $occupancy->windows($r, $from, $hours) : [],
            ])->values(),
            'occupancy' => $withOccupancy
                ? $occupancy->byDay($resources, $bookings, $closures, $hours, $timeslots, $days)
                : (object) [],
            'sessions' => $view === 'day' ? $occupancy->sessions($timeslots, $bookings, $closures, $from) : [],
            'closures' => $closures->map(fn (Closure $c) => [
                'id' => $c->id,
                'starts_at' => $c->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $c->ends_at->format('Y-m-d\TH:i'),
                'reason' => $c->reason,
                'resource_type_id' => $c->resource_type_id,
                'resource_id' => $c->resource_id,
                'scope' => $c->resource->name ?? $c->type->name ?? __('Celotno podjetje'),
            ])->values(),
        ]);
    }
}

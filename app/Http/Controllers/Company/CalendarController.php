<?php

namespace App\Http\Controllers\Company;

use App\Models\Booking;
use App\Models\Closure;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Support\BookingPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Koledar zasedenosti: teden (dnevi × rezervacije) ali časovnica po virih za dva tedna.
 */
class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'type' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'view' => ['nullable', 'in:week,timeline'],
        ]);

        $context = $this->actor($request);
        $view = $validated['view'] ?? 'week';
        $date = Carbon::parse($validated['date'] ?? today()->toDateString())->startOfDay();
        $from = $view === 'week' ? $date->copy()->startOfWeek() : $date->copy();
        $to = $from->copy()->addDays($view === 'week' ? 7 : 14);

        $types = ResourceType::query()->ordered()->get();
        $type = isset($validated['type']) ? $types->firstWhere('id', (int) $validated['type']) : null;

        $bookings = Booking::query()
            ->visibleTo($context)
            ->with(['type', 'resource', 'service', 'timeslot'])
            ->active()
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->when($type, fn ($q) => $q->where('resource_type_id', $type->id))
            ->orderBy('starts_at')
            ->get();

        // Kdor vidi samo svoje rezervacije, v časovnici vidi samo svoje vire
        $resources = Resource::query()
            ->with('type:id,name')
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

        return Inertia::render('company/bookings/calendar', [
            'view' => $view,
            'from' => $from->toDateString(),
            'to' => $to->copy()->subDay()->toDateString(),
            'date' => $date->toDateString(),
            'type_id' => $type?->id,
            'types' => $types->map(fn (ResourceType $t) => ['id' => $t->id, 'name' => $t->name, 'color' => $t->color])->values(),
            'bookings' => $bookings->map(fn (Booking $b) => BookingPresenter::booking($b, true))->values(),
            'resources' => $resources->map(fn (Resource $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'color' => $r->color,
                'type_id' => $r->resource_type_id,
                'type' => $r->type?->name,
            ])->values(),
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

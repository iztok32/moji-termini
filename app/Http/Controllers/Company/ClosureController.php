<?php

namespace App\Http\Controllers\Company;

use App\Authorization\CompanyContext;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Support\BookingPresenter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Urnik: zaprtja in odsotnosti (prazniki, dopust, servis …). Ob dodajanju lahko prizadete
 * rezervacije odpove.
 */
class ClosureController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): Response
    {
        $context = $this->actor($request);

        $closures = Closure::query()
            ->with(['type:id,name', 'resource:id,name'])
            ->where('ends_at', '>=', now()->subDays(30))
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Closure $c) => [
                'id' => $c->id,
                'type' => $c->type?->name,
                'resource' => $c->resource?->name,
                'starts_at' => $c->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $c->ends_at->format('Y-m-d\TH:i'),
                'reason' => $c->reason,
            ])
            ->values();

        return Inertia::render('company/schedule/index', [
            'closures' => $closures,
            'types' => ResourceType::query()->ordered()->get()
                ->map(fn (ResourceType $t) => ['id' => $t->id, 'name' => $t->name, 'slug' => $t->slug])->values(),
            'resources' => Resource::query()->orderBy('name')->get(['id', 'name', 'resource_type_id']),
            'can_edit' => $context->allows('schedule.edit'),
            'can_edit_offer' => $context->allows('services.view'),
        ]);
    }

    /** Aktivne rezervacije, ki jih zadene zaprtje (predogled v obrazcu). */
    public function affected(Request $request): JsonResponse
    {
        $context = $this->actor($request);
        $bookings = $this->affectedBookings($this->closure($request), $context);

        return response()->json([
            'count' => $bookings->count(),
            'can_cancel' => $context->allows('bookings.edit'),
            'bookings' => $bookings->take(20)->map(fn (Booking $b) => [
                'reference' => $b->reference,
                'title' => $b->title(),
                'when' => BookingPresenter::when($b),
                'customer' => $b->customer_name,
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $context = $this->actor($request);
        $closure = $this->closure($request);
        $cancel = $request->boolean('cancel_bookings');

        abort_if($cancel && ! $context->allows('bookings.edit'), 403);

        $closure->save();

        if (! $cancel) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Zaprtje je dodano.')]);

            return back();
        }

        /** @var User $actor */
        $actor = $request->user();
        $reason = $closure->reason ?: __('Zaprto');
        $cancelled = 0;
        foreach ($this->affectedBookings($closure, $context) as $booking) {
            $this->bookings->changeStatus($booking, BookingStatus::Cancelled, $actor, $reason);
            $cancelled++;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Zaprtje je dodano, odpovedanih rezervacij: :cancelled.', ['cancelled' => $cancelled])]);

        return back();
    }

    public function destroy(Closure $closure): RedirectResponse
    {
        $closure->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Zaprtje je izbrisano.')]);

        return back();
    }

    /** Zaprtje iz obrazca (še ne shranjeno). Tip in vir morata biti iz aktivnega podjetja. */
    private function closure(Request $request): Closure
    {
        $company = $this->company($request);
        $allDay = $request->boolean('all_day');

        $validated = $request->validate([
            'resource_type_id' => ['nullable', 'integer', Rule::exists('resource_types', 'id')->where('company_id', $company->id)->whereNull('deleted_at')],
            'resource_id' => ['nullable', 'integer', Rule::exists('resources', 'id')->where('company_id', $company->id)->whereNull('deleted_at')],
            'starts_at' => ['required', 'date'],
            // Celodnevno zaprtje je lahko en sam dan (prvi = zadnji dan)
            'ends_at' => ['required', 'date', $allDay ? 'after_or_equal:starts_at' : 'after:starts_at'],
            'all_day' => ['boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $closure = new Closure([
            'resource_type_id' => $validated['resource_type_id'] ?? null,
            'resource_id' => $validated['resource_id'] ?? null,
            'reason' => $validated['reason'] ?? null,
        ]);
        $closure->company_id = $company->id;

        // Zaprtje za vir vedno nosi tudi tip vira
        if ($closure->resource_id) {
            $closure->resource_type_id = (int) Resource::query()->whereKey($closure->resource_id)->value('resource_type_id');
        }

        // Celodnevno: od začetka prvega do konca zadnjega dne
        $starts = Carbon::parse($validated['starts_at']);
        $ends = Carbon::parse($validated['ends_at']);
        if ($allDay) {
            $starts = $starts->startOfDay();
            $ends = $ends->startOfDay()->addDay();
        }
        $closure->starts_at = $starts->toImmutable();
        $closure->ends_at = $ends->toImmutable();

        return $closure;
    }

    /**
     * @return Collection<int, Booking>
     */
    private function affectedBookings(Closure $closure, CompanyContext $context): Collection
    {
        return Booking::query()
            ->visibleTo($context)
            ->with(['type', 'resource', 'service', 'timeslot'])
            ->active()
            ->where('starts_at', '<', $closure->ends_at)
            ->where('ends_at', '>', $closure->starts_at)
            ->when($closure->resource_id, fn ($q, $id) => $q->where('resource_id', $id))
            ->when(! $closure->resource_id && $closure->resource_type_id, fn ($q) => $q->where('resource_type_id', $closure->resource_type_id))
            ->orderBy('starts_at')
            ->get();
    }
}

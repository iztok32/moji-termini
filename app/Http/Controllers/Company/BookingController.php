<?php

namespace App\Http\Controllers\Company;

use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\Service;
use App\Models\User;
use App\Services\Booking\Availability;
use App\Services\Booking\BookingService;
use App\Support\BookingPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Rezervacije za osebje: seznam, podrobnosti, vnos za stranko, sprememba statusa in dodelitev vira.
 * Kdor ima samo bookings.view, vidi le svoje rezervacije (Booking::visibleTo).
 */
class BookingController extends Controller
{
    // Osebje lahko vnaša rezervacije do leto dni vnaprej, ne glede na okno za stranke
    private const STAFF_DAYS_AHEAD = 365;

    public function __construct(
        private BookingService $bookings,
        private Availability $availability,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'type' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_merge(['active'], array_column(BookingStatus::cases(), 'value')))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $context = $this->actor($request);

        $query = Booking::query()
            ->visibleTo($context)
            ->with(['type', 'resource', 'service', 'timeslot'])
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('resource_type_id', $type))
            ->when($filters['status'] ?? null, fn ($q, $status) => $status === 'active' ? $q->active() : $q->where('status', $status))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('ends_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('starts_at', '<', Carbon::parse($to)->addDay()->startOfDay()))
            ->when($filters['q'] ?? null, function ($q, string $term) {
                $like = '%'.mb_strtolower($term).'%';
                $q->where(fn ($q) => $q
                    ->whereRaw('LOWER(customer_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(customer_email) LIKE ?', [$like])
                    ->orWhere('customer_phone', 'like', '%'.$term.'%')
                    ->orWhere('reference', mb_strtoupper(trim($term))));
            });

        // Brez filtra datuma najprej prihajajoče, sicer kronološko
        $upcomingOnly = empty($filters['from']) && empty($filters['to']);
        if ($upcomingOnly) {
            $query->where('ends_at', '>=', today());
        }

        $paginator = $query->orderBy('starts_at')->paginate(30)->withQueryString();

        return Inertia::render('company/bookings/index', [
            'bookings' => [
                'data' => array_map(fn (Booking $b) => BookingPresenter::booking($b, true), $paginator->items()),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'prev_page_url' => $paginator->previousPageUrl(),
                'next_page_url' => $paginator->nextPageUrl(),
            ],
            'filters' => $filters + ['upcoming_only' => $upcomingOnly],
            'types' => $this->typeOptions(withTrashed: true),
            'statuses' => BookingStatus::options(),
            'can_create' => $context->allows('bookings.create'),
        ]);
    }

    public function show(Request $request, Booking $booking): Response
    {
        $context = $this->actor($request);
        abort_unless($booking->isVisibleTo($context), 403);

        $canEdit = $context->allows('bookings.edit');

        return Inertia::render('company/bookings/show', [
            'booking' => BookingPresenter::booking($booking, true),
            'manage_url' => $booking->manageUrl(),
            'transitions' => $canEdit
                ? array_map(fn (string $s) => ['value' => $s, 'label' => BookingStatus::from($s)->label()], $this->bookings->allowedTransitions($booking))
                : [],
            'resources' => Resource::query()
                ->where('resource_type_id', $booking->resource_type_id)
                ->active()
                ->orderBy('display_order')->orderBy('name')
                ->get(['id', 'name']),
            'can_edit' => $canEdit,
            'history' => BookingPresenter::history($booking),
        ]);
    }

    /**
     * Vnos rezervacije za stranko: najprej izbira tipa, nato izbirnik termina za ta tip.
     */
    public function create(Request $request): Response
    {
        $slug = $request->query('type');
        $type = is_string($slug) ? ResourceType::query()->where('slug', $slug)->first() : null;

        return Inertia::render('company/bookings/create', [
            'types' => $this->typeOptions(),
            'type' => $type ? BookingPresenter::type($type) : null,
            'resources' => $type ? $this->availability->eligibleResources($type)->map(fn (Resource $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'description' => $r->description,
                'color' => $r->color,
                'price' => Availability::price($r->price),
                'capacity' => $r->capacity,
                'max_guests' => $r->max_guests,
                'properties' => $r->properties ?? [],
            ])->values() : [],
            'services' => $type?->booking_mode === BookingMode::Service ? $this->services($type) : [],
            'today' => today()->toDateString(),
            'last_bookable_date' => today()->addDays(self::STAFF_DAYS_AHEAD)->toDateString(),
        ]);
    }

    /** Razpoložljivost za izbirnik (JSON); osebje vidi tudi termine zunaj okna za stranke. */
    public function availability(Request $request, ResourceType $resourceType): JsonResponse
    {
        $handler = $this->bookings->handler($resourceType);
        $query = $request->validate($handler->availabilityRules());

        return response()->json($handler->availability($resourceType, $query, true));
    }

    public function store(Request $request): RedirectResponse
    {
        $type = ResourceType::query()->where('slug', (string) $request->input('resource_type'))->firstOrFail();

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate($this->bookings->rules($type, $user));

        $booking = $this->bookings->create($type, $validated, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Rezervacija :reference je vnesena.', ['reference' => $booking->reference])]);

        return to_route('company.bookings.show', $booking);
    }

    /** Dodelitev vira in interne opombe. */
    public function update(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->isVisibleTo($this->actor($request)), 403);

        $validated = $request->validate([
            'resource_id' => ['sometimes', 'nullable', 'integer'],
            'internal_notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (array_key_exists('resource_id', $validated)) {
            $this->bookings->assignResource($booking, $validated['resource_id'] !== null ? (int) $validated['resource_id'] : null, $user);
        }
        if (array_key_exists('internal_notes', $validated)) {
            $this->bookings->updateInternalNotes($booking, $validated['internal_notes'], $user);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Rezervacija je posodobljena.')]);

        return back();
    }

    public function status(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->isVisibleTo($this->actor($request)), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(BookingStatus::class)],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $this->bookings->changeStatus($booking, BookingStatus::from($validated['status']), $user, $validated['reason'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status: :status.', ['status' => $booking->status->label()])]);

        return back();
    }

    /**
     * @return list<array{id: int, name: string, slug: string, icon: string, color: string|null, booking_mode: string, mode_label: string, is_active: bool}>
     */
    private function typeOptions(bool $withTrashed = false): array
    {
        return array_values(ResourceType::query()
            ->when($withTrashed, fn ($q) => $q->withTrashed())
            ->ordered()
            ->get()
            ->map(fn (ResourceType $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'icon' => $t->icon,
                'color' => $t->color,
                'booking_mode' => $t->booking_mode->value,
                'mode_label' => $t->booking_mode->label(),
                'is_active' => $t->is_active,
            ])
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function services(ResourceType $type): array
    {
        return array_values(Service::query()
            ->with('resources:id')
            ->where('resource_type_id', $type->id)
            ->active()
            ->orderBy('display_order')->orderBy('name')
            ->get()
            ->map(fn (Service $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'description' => $s->description,
                'duration_minutes' => $s->duration_minutes,
                'price' => Availability::price($s->price),
                'resource_ids' => Availability::ids($s->resources),
            ])
            ->all());
    }
}

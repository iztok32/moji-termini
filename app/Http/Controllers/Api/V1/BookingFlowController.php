<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookingMode;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\Service;
use App\Models\User;
use App\Services\Booking\Availability;
use App\Services\Booking\BookingService;
use App\Support\ApiPresenter;
use App\Support\BookingPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Rezervacija v aplikaciji: podatki za izbirnik, razpoložljivost in oddaja. Ista pravila kot na
 * javni strani (Site\BookingFlowController); v aplikaciji rezervira samo prijavljen uporabnik.
 */
class BookingFlowController extends Controller
{
    public function __construct(
        private BookingService $bookings,
        private Availability $availability,
    ) {}

    public function show(Company $company, string $type): JsonResponse
    {
        $resourceType = $this->type($company, $type);

        return response()->json([
            'company' => ApiPresenter::company($company),
            'type' => BookingPresenter::type($resourceType),
            'resources' => $this->availability->eligibleResources($resourceType)
                ->map(fn (Resource $r) => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'description' => $r->description,
                    'color' => $r->color,
                    'price' => Availability::price($r->price),
                    'capacity' => $r->capacity,
                    'max_guests' => $r->max_guests,
                    'properties' => $r->properties ?? [],
                ])->values(),
            'services' => $resourceType->booking_mode === BookingMode::Service ? $this->services($resourceType) : [],
            'today' => today()->toDateString(),
            'last_bookable_date' => today()->addDays($resourceType->max_advance_days)->toDateString(),
        ]);
    }

    public function availability(Request $request, Company $company, string $type): JsonResponse
    {
        $resourceType = $this->type($company, $type);
        $handler = $this->bookings->handler($resourceType);
        $query = $request->validate($handler->availabilityRules());

        return response()->json($handler->availability($resourceType, $query, false));
    }

    public function store(Request $request, Company $company, string $type): JsonResponse
    {
        $resourceType = $this->type($company, $type);
        /** @var User $user */
        $user = $request->user();

        // Uporabnik rezervira zase kot stranka, tudi če je član osebja
        $rules = $this->bookings->rules($resourceType, null);
        unset($rules['customer_name'], $rules['customer_email']);
        $rules['customer_phone'] = 'nullable|string|max:40';
        $validated = $request->validate($rules);

        $booking = $this->bookings->create($resourceType, $validated, $user, forCustomer: true);

        return response()->json([
            'booking' => ApiPresenter::customerBooking($booking),
            'message' => $booking->status->value === 'pending'
                ? __('Hvala! Rezervacija je oddana in čaka na potrditev.')
                : __('Hvala! Rezervacija je potrjena.'),
        ], 201);
    }

    /** Aktivna ponudba aktivnega podjetja. */
    private function type(Company $company, string $slug): ResourceType
    {
        abort_unless($company->is_active, 404);

        return ResourceType::withoutGlobalScope('company')
            ->where('company_id', $company->id)
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function services(ResourceType $type): array
    {
        return array_values(Service::withoutGlobalScope('company')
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

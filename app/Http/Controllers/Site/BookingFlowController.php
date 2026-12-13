<?php

namespace App\Http\Controllers\Site;

use App\Enums\BookingMode;
use App\Http\Controllers\Controller;
use App\Models\Company;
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
use Inertia\Inertia;
use Inertia\Response;

/**
 * Javna rezervacija: stran z izbirnikom, razpoložljivost (JSON) in oddaja. Gost rezervira s
 * podatki za stik (če ponudba dovoli goste), prijavljen uporabnik na svoje ime.
 */
class BookingFlowController extends Controller
{
    public function __construct(
        private BookingService $bookings,
        private Availability $availability,
    ) {}

    public function show(Request $request, Company $company, string $type): Response
    {
        $resourceType = $this->type($request, $company, $type);
        $user = $request->user();

        // Po prijavi ali registraciji nazaj na rezervacijo
        if (! $user && ! $resourceType->allow_guests) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return Inertia::render('site/book', [
            'company' => ['name' => $company->name, 'slug' => $company->slug],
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
            'requires_login' => ! $user && ! $resourceType->allow_guests,
            'customer' => $user ? ['name' => $user->name, 'email' => $user->email] : null,
        ]);
    }

    public function availability(Request $request, Company $company, string $type): JsonResponse
    {
        $resourceType = $this->type($request, $company, $type);
        $handler = $this->bookings->handler($resourceType);
        $query = $request->validate($handler->availabilityRules());

        // Javna stran: pravila za stranke (okno za rezervacije), tudi za prijavljeno osebje
        return response()->json($handler->availability($resourceType, $query, false));
    }

    public function store(Request $request, Company $company, string $type): RedirectResponse
    {
        $resourceType = $this->type($request, $company, $type);
        /** @var User|null $user */
        $user = $request->user();

        // Na javni strani vedno rezervira stranka zase, tudi če je član osebja
        $rules = $this->bookings->rules($resourceType, null);
        if ($user) {
            unset($rules['customer_name'], $rules['customer_email']);
            $rules['customer_phone'] = 'nullable|string|max:40';
        }
        $validated = $request->validate($rules);

        $booking = $this->bookings->create($resourceType, $validated, $user, forCustomer: true);

        Inertia::flash('toast', ['type' => 'success', 'message' => $booking->status->value === 'pending'
            ? __('Hvala! Rezervacija je oddana in čaka na potrditev.')
            : __('Hvala! Rezervacija je potrjena.')]);

        return redirect()->to($booking->manageUrl());
    }

    /** Ponudba podjetja; izklopljeno ponudbo vidi samo osebje podjetja. */
    private function type(Request $request, Company $company, string $slug): ResourceType
    {
        abort_unless($company->is_active, 404);

        $type = ResourceType::withoutGlobalScope('company')
            ->where('company_id', $company->id)
            ->where('slug', $slug)
            ->firstOrFail();

        abort_unless($type->is_active || $this->bookings->privileged($type, $request->user()), 404);

        return $type;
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

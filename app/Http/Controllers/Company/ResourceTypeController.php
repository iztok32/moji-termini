<?php

namespace App\Http\Controllers\Company;

use App\Enums\BookingMode;
use App\Enums\ResourceSelection;
use App\Models\Booking;
use App\Models\Resource;
use App\Models\ResourcePhoto;
use App\Models\ResourceType;
use App\Models\Service;
use App\Models\Timeslot;
use App\Models\WorkingHour;
use App\Services\Booking\Modes\NightlyHandler;
use App\Support\Amenities;
use App\Support\BookingPresets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ponudba podjetja: tipi rezervacij (vsak ima svoj način rezervacije in pravila) in njihova vsebina.
 */
class ResourceTypeController extends Controller
{
    public function index(Request $request): Response
    {
        $types = ResourceType::query()
            ->ordered()
            ->withCount([
                'resources',
                'bookings as upcoming_count' => fn ($q) => $q->active()->where('starts_at', '>=', now()),
            ])
            ->get()
            ->map(fn (ResourceType $type) => [
                'id' => $type->id,
                'name' => $type->name,
                'slug' => $type->slug,
                'icon' => $type->icon,
                'color' => $type->color,
                'booking_mode' => $type->booking_mode->value,
                'mode_label' => $type->booking_mode->label(),
                'is_active' => $type->is_active,
                'allow_guests' => $type->allow_guests,
                'requires_approval' => $type->requires_approval,
                'resources_count' => (int) $type->getAttribute('resources_count'),
                'upcoming_count' => (int) $type->getAttribute('upcoming_count'),
            ]);

        return Inertia::render('company/offer/index', [
            'types' => $types,
            'can_create' => $request->user()?->can('services.create') === true,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('company/offer/create', [
            'presets' => BookingPresets::options(),
            'modes' => BookingMode::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'preset' => ['nullable', Rule::in(array_keys(BookingPresets::all()))],
            'with_samples' => ['boolean'],
            'name' => ['required', 'string', 'max:255'],
            'booking_mode' => ['required_without:preset', 'nullable', Rule::enum(BookingMode::class)],
        ]);

        $company = $this->company($request);

        if (! $company->canAddOffer()) {
            throw ValidationException::withMessages(['name' => __('Paket :plan dovoli največ :count ponudb. Za več ponudb izberite večji paket.', ['plan' => $company->plan->name, 'count' => $company->plan->max_offers])]);
        }

        if (! empty($data['preset'])) {
            $type = BookingPresets::apply($company, $data['preset'], (bool) ($data['with_samples'] ?? false), ['name' => $data['name']]);
        } else {
            $type = new ResourceType([
                'name' => $data['name'],
                'booking_mode' => $data['booking_mode'],
                'is_active' => false,
            ]);
            $type->company_id = $company->id;
            $type->slug = BookingPresets::uniqueSlug($company, $data['name']);
            $type->display_order = BookingPresets::nextOrder($company);
            $type->save();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Ponudba je ustvarjena. Preglejte nastavitve in dodajte vire.')]);

        return to_route('company.resource-types.edit', $type);
    }

    public function edit(Request $request, ResourceType $resourceType): Response
    {
        $type = $resourceType;
        $user = $request->user();

        return Inertia::render('company/offer/edit', [
            'type' => [
                'id' => $type->id,
                'name' => $type->name,
                'slug' => $type->slug,
                'description' => $type->description,
                'icon' => $type->icon,
                'color' => $type->color,
                'booking_mode' => $type->booking_mode->value,
                'resource_label' => $type->resource_label,
                'resource_label_display' => $type->resourceLabel(),
                'resource_selection' => $type->resource_selection->value,
                'allow_guests' => $type->allow_guests,
                'requires_approval' => $type->requires_approval,
                'min_advance_minutes' => $type->min_advance_minutes,
                'max_advance_days' => $type->max_advance_days,
                'cancellation_hours' => $type->cancellation_hours,
                'slot_interval_minutes' => $type->slot_interval_minutes,
                'min_duration_minutes' => $type->min_duration_minutes,
                'max_duration_minutes' => $type->max_duration_minutes,
                'nightly_unit' => $type->countsDays() ? 'day' : 'night',
                'check_in_time' => $type->check_in_time ? substr($type->check_in_time, 0, 5) : null,
                'check_out_time' => $type->check_out_time ? substr($type->check_out_time, 0, 5) : null,
                'default_check_in' => NightlyHandler::checkIn($type),
                'default_check_out' => NightlyHandler::checkOut($type),
                'min_units' => $type->min_units,
                'max_units' => $type->max_units,
                'max_quantity_per_booking' => $type->max_quantity_per_booking,
                'is_active' => $type->is_active,
            ],
            'resources' => Resource::query()
                ->with('photos')
                ->where('resource_type_id', $type->id)
                ->orderBy('display_order')->orderBy('name')
                ->get()
                ->map(fn (Resource $r) => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'description' => $r->description,
                    'color' => $r->color,
                    'capacity' => $r->capacity,
                    'max_guests' => $r->max_guests,
                    'price' => $r->price !== null ? (float) $r->price : null,
                    'user_id' => $r->user_id,
                    'properties' => $r->properties ?? [],
                    'amenities' => $r->amenities ?? [],
                    'photos' => $r->photos->map(fn (ResourcePhoto $p) => $p->present())->values(),
                    'is_active' => $r->is_active,
                ]),
            'amenity_options' => Amenities::options(),
            'services' => Service::query()
                ->with('resources:id')
                ->where('resource_type_id', $type->id)
                ->orderBy('display_order')->orderBy('name')
                ->get()
                ->map(fn (Service $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'description' => $s->description,
                    'duration_minutes' => $s->duration_minutes,
                    'buffer_minutes' => $s->buffer_minutes,
                    'price' => $s->price !== null ? (float) $s->price : null,
                    'is_active' => $s->is_active,
                    'resource_ids' => $s->resources->pluck('id')->all(),
                ]),
            'timeslots' => Timeslot::query()
                ->with(['resources:id', 'staff:id'])
                ->where('resource_type_id', $type->id)
                ->orderBy('display_order')->orderBy('start_time')
                ->get()
                ->map(fn (Timeslot $t) => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'description' => $t->description,
                    'weekdays' => array_map('intval', $t->weekdays),
                    'start_time' => substr($t->start_time, 0, 5),
                    'end_time' => substr($t->end_time, 0, 5),
                    'valid_from' => $t->valid_from?->toDateString(),
                    'valid_to' => $t->valid_to?->toDateString(),
                    'capacity' => $t->capacity,
                    'price' => $t->price !== null ? (float) $t->price : null,
                    'is_active' => $t->is_active,
                    'resource_ids' => $t->resources->pluck('id')->all(),
                    'staff_ids' => $t->staff->pluck('id')->all(),
                ]),
            'working_hours' => WorkingHour::query()
                ->where('resource_type_id', $type->id)
                ->orderBy('weekday')->orderBy('start_time')
                ->get()
                ->map(fn (WorkingHour $h) => [
                    'resource_id' => $h->resource_id,
                    'weekday' => $h->weekday,
                    'start_time' => substr($h->start_time, 0, 5),
                    'end_time' => substr($h->end_time, 0, 5),
                ]),
            // Zaposleni za dodelitev viru (npr. frizer) ali vodenje termina
            'staff' => $this->company($request)->members()
                ->wherePivot('is_active', true)
                ->orderBy('name')
                ->get(['users.id', 'users.name'])
                ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name]),
            'modes' => BookingMode::options(),
            'selections' => ResourceSelection::options(),
            'can' => [
                'edit' => $user?->can('services.edit') === true,
                'delete' => $user?->can('services.delete') === true,
                'edit_hours' => $user?->can('schedule.edit') === true,
            ],
        ]);
    }

    public function update(Request $request, ResourceType $resourceType): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('resource_types', 'slug')->where('company_id', $resourceType->company_id)->ignore($resourceType->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'icon' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'booking_mode' => ['required', Rule::enum(BookingMode::class)],
            'resource_label' => ['nullable', 'string', 'max:100'],
            'resource_selection' => ['required', Rule::enum(ResourceSelection::class)],
            'allow_guests' => ['boolean'],
            'requires_approval' => ['boolean'],
            'min_advance_minutes' => ['required', 'integer', 'min:0', 'max:525600'],
            'max_advance_days' => ['required', 'integer', 'min:0', 'max:1095'],
            'cancellation_hours' => ['nullable', 'integer', 'min:0', 'max:8760'],
            'slot_interval_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'min_duration_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'max_duration_minutes' => ['nullable', 'integer', 'min:5', 'max:1440', 'gte:min_duration_minutes'],
            'nightly_unit' => ['required', 'in:night,day'],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'min_units' => ['required', 'integer', 'min:1', 'max:365'],
            'max_units' => ['nullable', 'integer', 'min:1', 'max:365', 'gte:min_units'],
            'max_quantity_per_booking' => ['required', 'integer', 'min:1', 'max:100'],
            'is_active' => ['boolean'],
        ], [
            'slug.regex' => __('Naslov sme vsebovati samo male črke, številke in vezaje.'),
        ]);

        // Zamenjava načina ob prihodnjih rezervacijah bi jih pustila brez pravil
        if ($data['booking_mode'] !== $resourceType->booking_mode->value && $resourceType->hasUpcomingBookings()) {
            return back()->withErrors(['booking_mode' => __('Načina rezervacije ni mogoče spremeniti, dokler so prihodnje rezervacije.')]);
        }

        $data['icon'] = ($data['icon'] ?? null) ?: 'calendar';
        $resourceType->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Nastavitve so shranjene.')]);

        return to_route('company.resource-types.edit', $resourceType);
    }

    public function destroy(ResourceType $resourceType): RedirectResponse
    {
        if ($resourceType->hasUpcomingBookings()) {
            return back()->withErrors(['type' => __('Ponudba ima prihodnje rezervacije. Namesto izbrisa jo izklopite ali najprej odpovejte rezervacije.')]);
        }

        // Sprosti slug za morebitno novo ponudbo z istim imenom
        $resourceType->update(['slug' => substr($resourceType->slug, 0, 70).'-izbrisano-'.$resourceType->id, 'is_active' => false]);
        $resourceType->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Ponudba je izbrisana.')]);

        return to_route('company.resource-types.index');
    }

    /** Ali ima vir, storitev ali termin prihodnje aktivne rezervacije. */
    public static function hasUpcoming(string $column, int $id): bool
    {
        return Booking::query()->where($column, $id)->active()->where('ends_at', '>=', now())->exists();
    }
}

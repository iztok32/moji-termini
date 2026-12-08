<?php

namespace Tests\Feature\Booking;

use App\Authorization\RoleTemplates;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\User;
use App\Models\WorkingHour;
use App\Support\BookingPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Administracija ponudbe: tipi rezervacij, viri, storitve, termini in delovni čas.
 */
class OfferManagementTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = $this->createCompany();
        $this->owner = $this->ownerOf($this->company);
    }

    public function test_offer_list_requires_services_view(): void
    {
        BookingPresets::apply($this->company, 'hairdresser');

        $this->actingAs($this->owner)->get(route('company.resource-types.index'))
            ->assertInertia(fn ($page) => $page
                ->component('company/offer/index')
                ->has('types', 1)
                ->where('types.0.booking_mode', 'service')
                ->where('types.0.resources_count', 2)
                ->where('can_create', true));

        // Zaposleni ponudbo vidi, ne more pa je dodajati ali urejati
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);
        $this->actingAs($staff)->get(route('company.resource-types.index'))->assertOk();
        $this->actingAs($staff)->get(route('company.resource-types.create'))->assertForbidden();

        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get(route('company.resource-types.index'))->assertRedirect();
    }

    public function test_owner_creates_offer_from_preset_with_samples(): void
    {
        $this->actingAs($this->owner)
            ->post(route('company.resource-types.store'), ['preset' => 'court', 'with_samples' => true, 'name' => 'Igrišča'])
            ->assertRedirect(route('company.resource-types.edit', 'igrisca'));

        $type = ResourceType::withoutGlobalScopes()->where('company_id', $this->company->id)->firstOrFail();
        $this->assertSame('Igrišča', $type->name);
        $this->assertSame('hourly', $type->booking_mode->value);
        $this->assertSame(2, Resource::withoutGlobalScopes()->where('resource_type_id', $type->id)->where('company_id', $this->company->id)->count());
        $this->assertSame(7, WorkingHour::withoutGlobalScopes()->where('resource_type_id', $type->id)->count());

        $this->actingAs($this->owner)->get(route('company.resource-types.edit', $type))
            ->assertInertia(fn ($page) => $page
                ->component('company/offer/edit')
                ->where('type.name', 'Igrišča')
                ->has('resources', 2)
                ->has('working_hours', 7)
                ->where('can.edit', true));
    }

    public function test_empty_offer_with_booking_mode_starts_inactive(): void
    {
        $this->actingAs($this->owner)
            ->post(route('company.resource-types.store'), ['name' => 'Delavnice', 'booking_mode' => 'timeslot'])
            ->assertRedirect();

        $type = ResourceType::withoutGlobalScopes()->where('slug', 'delavnice')->firstOrFail();
        $this->assertFalse($type->is_active);
        $this->assertSame($this->company->id, $type->company_id);

        $this->actingAs($this->owner)
            ->post(route('company.resource-types.store'), ['name' => 'Brez načina'])
            ->assertSessionHasErrors('booking_mode');
    }

    public function test_offers_of_another_company_are_not_accessible(): void
    {
        $other = BookingPresets::apply($this->createCompany(), 'hairdresser');
        $resource = Resource::withoutGlobalScopes()->where('resource_type_id', $other->id)->firstOrFail();

        $this->actingAs($this->owner)->get(route('company.resource-types.edit', $other->slug))->assertNotFound();
        $this->actingAs($this->owner)->put(route('company.resources.update', $resource), ['name' => 'X', 'capacity' => 1])->assertNotFound();
        $this->actingAs($this->owner)->post(route('company.resources.store', $other->slug), ['name' => 'X', 'capacity' => 1])->assertNotFound();
    }

    public function test_same_slug_can_be_used_by_different_companies(): void
    {
        BookingPresets::apply($this->createCompany(), 'hairdresser');
        $type = BookingPresets::apply($this->company, 'hairdresser');

        $this->assertSame('frizerski-salon', $type->slug);
        $this->assertSame('frizerski-salon-2', BookingPresets::apply($this->company, 'hairdresser')->slug);
    }

    public function test_owner_updates_settings_and_mode_is_locked_with_upcoming_bookings(): void
    {
        $type = BookingPresets::apply($this->company, 'court');
        $settings = [
            'name' => 'Tenis', 'slug' => 'tenis', 'booking_mode' => 'hourly', 'resource_selection' => 'auto',
            'min_advance_minutes' => 0, 'max_advance_days' => 30, 'slot_interval_minutes' => 30,
            'nightly_unit' => 'night', 'min_units' => 1, 'max_quantity_per_booking' => 4, 'is_active' => true,
        ];

        $this->actingAs($this->owner)->put(route('company.resource-types.update', $type), $settings)
            ->assertRedirect(route('company.resource-types.edit', 'tenis'));
        $this->assertSame(30, $type->refresh()->slot_interval_minutes);

        Booking::create([
            'resource_type_id' => $type->id,
            'customer_name' => 'Ana', 'customer_email' => 'ana@example.test',
            'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(),
        ]);

        $this->actingAs($this->owner)->put(route('company.resource-types.update', $type), ['booking_mode' => 'service'] + $settings)
            ->assertSessionHasErrors('booking_mode');
        $this->actingAs($this->owner)->delete(route('company.resource-types.destroy', $type))
            ->assertSessionHasErrors('type');
    }

    public function test_resource_can_only_be_linked_to_a_company_member(): void
    {
        $type = BookingPresets::apply($this->company, 'hairdresser');
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);
        $stranger = User::factory()->create();

        $this->actingAs($this->owner)
            ->post(route('company.resources.store', $type), ['name' => 'Eva', 'capacity' => 1, 'user_id' => $stranger->id])
            ->assertSessionHasErrors('user_id');

        $this->actingAs($this->owner)
            ->post(route('company.resources.store', $type), ['name' => 'Eva', 'capacity' => 1, 'user_id' => $staff->id, 'properties' => [['label' => 'Jezik', 'value' => 'angleščina']]])
            ->assertSessionHasNoErrors();

        $eva = Resource::query()->withoutGlobalScopes()->where('name', 'Eva')->firstOrFail();
        $this->assertSame($staff->id, $eva->user_id);
        $this->assertSame($this->company->id, $eva->company_id);
        $this->assertSame([['label' => 'Jezik', 'value' => 'angleščina']], $eva->properties);
    }

    public function test_working_hours_are_validated_and_need_schedule_edit(): void
    {
        $type = BookingPresets::apply($this->company, 'court');
        $url = route('company.working-hours.update', $type);

        $this->actingAs($this->owner)->put($url, ['hours' => [
            ['weekday' => 1, 'start_time' => '08:00', 'end_time' => '12:00'],
            ['weekday' => 1, 'start_time' => '11:00', 'end_time' => '15:00'],
        ]])->assertSessionHasErrors('hours.1.start_time');

        $this->actingAs($this->owner)->put($url, ['hours' => [
            ['weekday' => 1, 'start_time' => '08:00', 'end_time' => '12:00'],
            ['weekday' => 1, 'start_time' => '13:00', 'end_time' => '17:00'],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(2, WorkingHour::withoutGlobalScopes()->where('resource_type_id', $type->id)->count());

        // Zaposleni ima samo ogled urnika
        $this->actingAs($this->memberOf($this->company, RoleTemplates::STAFF))->put($url, ['hours' => []])->assertForbidden();
    }

    public function test_timeslot_staff_must_be_company_members(): void
    {
        $type = BookingPresets::apply($this->company, 'group_classes', false);
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);
        $stranger = User::factory()->create();

        $this->actingAs($this->owner)->post(route('company.timeslots.store', $type), [
            'name' => 'Joga', 'weekdays' => [3, 1], 'start_time' => '18:00', 'end_time' => '19:00',
            'capacity' => 8, 'staff_ids' => [$staff->id, $stranger->id],
        ])->assertSessionHasNoErrors();

        $timeslot = $type->timeslots()->withoutGlobalScopes()->firstOrFail();
        $this->assertSame([1, 3], $timeslot->weekdays);
        $this->assertSame([$staff->id], $timeslot->staff()->pluck('users.id')->all());

        $this->actingAs($this->owner)->post(route('company.timeslots.store', $type), [
            'name' => 'Napačno', 'weekdays' => [1], 'start_time' => '19:00', 'end_time' => '18:00',
        ])->assertSessionHasErrors('end_time');
    }
}

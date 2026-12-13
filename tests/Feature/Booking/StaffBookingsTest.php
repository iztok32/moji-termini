<?php

namespace Tests\Feature\Booking;

use App\Authorization\RoleTemplates;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Closure;
use App\Models\Company;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\Service;
use App\Models\Timeslot;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Support\BookingPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Rezervacije za osebje: vnos, seznam in vidnost, statusi, dodelitev vira, koledar in zaprtja.
 * Čas je zamrznjen na ponedeljek, 1. 3. 2027 ob 8:00; frizerski salon dela v sredo 8–16.
 */
class StaffBookingsTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private Company $company;

    private User $owner;

    private ResourceType $salon;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-03-01 08:00:00');
        $this->company = $this->createCompany();
        $this->owner = $this->ownerOf($this->company);
        $this->salon = BookingPresets::apply($this->company, 'hairdresser');
    }

    private function resource(string $name): Resource
    {
        return Resource::query()->where('resource_type_id', $this->salon->id)->where('name', $name)->firstOrFail();
    }

    private function service(string $name): Service
    {
        return Service::query()->where('resource_type_id', $this->salon->id)->where('name', $name)->firstOrFail();
    }

    private function book(string $resource, string $time, ?User $actor = null, string $date = '2027-03-03'): Booking
    {
        return app(BookingService::class)->create($this->salon, [
            'service_id' => $this->service('Moško striženje')->id,
            'resource_id' => $this->resource($resource)->id,
            'date' => $date,
            'time' => $time,
            'customer_name' => 'Ana Novak',
            'customer_email' => 'ana@example.test',
        ], $actor);
    }

    public function test_staff_enters_booking_for_customer(): void
    {
        $this->actingAs($this->owner)
            ->get(route('company.bookings.create', ['type' => $this->salon->slug]))
            ->assertInertia(fn ($page) => $page
                ->component('company/bookings/create')
                ->where('type.slug', $this->salon->slug)
                ->has('resources', 2)
                ->has('services', 3)
                ->where('today', '2027-03-01')
                ->where('last_bookable_date', '2028-02-29'));

        $this->actingAs($this->owner)
            ->getJson(route('company.bookings.availability', [
                'resourceType' => $this->salon->slug,
                'service_id' => $this->service('Moško striženje')->id,
                'from' => '2027-03-03',
                'to' => '2027-03-03',
            ]))
            ->assertOk()
            ->assertJsonPath('days.0.date', '2027-03-03')
            ->assertJsonPath('days.0.slots.0.time', '08:00');

        $response = $this->actingAs($this->owner)->post(route('company.bookings.store'), [
            'resource_type' => $this->salon->slug,
            'service_id' => $this->service('Moško striženje')->id,
            'resource_id' => $this->resource('Maja')->id,
            'date' => '2027-03-03',
            'time' => '10:00',
            'customer_name' => 'Ana Novak',
            'customer_email' => 'ANA@example.test',
            'internal_notes' => 'Stalna stranka',
        ]);

        $booking = Booking::query()->sole();
        $response->assertRedirect(route('company.bookings.show', $booking));

        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame('ana@example.test', $booking->customer_email);
        $this->assertSame($this->owner->id, $booking->created_by_user_id);
        $this->assertSame('Stalna stranka', $booking->internal_notes);
        $this->assertSame('2027-03-03 10:00', $booking->starts_at->format('Y-m-d H:i'));

        // Isti frizer ob istem času ni več prost: napaka validacije pri izbiri
        $this->actingAs($this->owner)->post(route('company.bookings.store'), [
            'resource_type' => $this->salon->slug,
            'service_id' => $this->service('Moško striženje')->id,
            'resource_id' => $this->resource('Maja')->id,
            'date' => '2027-03-03',
            'time' => '10:00',
            'customer_name' => 'Bor Kos',
            'customer_email' => 'bor@example.test',
        ])->assertSessionHasErrors('time');
    }

    public function test_staff_without_create_permission_cannot_enter_bookings(): void
    {
        $role = $this->company->roles()->where('name', RoleTemplates::STAFF)->firstOrFail();
        $role->syncPermissions(array_values(array_diff($role->storedPermissions(), ['bookings.create'])));
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        $this->actingAs($staff)->get(route('company.bookings.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('company.bookings.store'), ['resource_type' => $this->salon->slug])->assertForbidden();
    }

    public function test_staff_with_view_only_sees_own_bookings(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);
        $this->resource('Maja')->update(['user_id' => $staff->id]);

        $own = $this->book('Maja', '10:00');
        $other = $this->book('Tina', '11:00');
        $entered = $this->book('Tina', '12:00', $staff);

        $this->actingAs($staff)->get(route('company.bookings.index'))
            ->assertInertia(fn ($page) => $page
                ->component('company/bookings/index')
                ->where('bookings.total', 2)
                ->where('bookings.data.0.reference', $own->reference)
                ->where('bookings.data.1.reference', $entered->reference));

        $this->actingAs($staff)->get(route('company.bookings.show', $own))->assertOk();
        $this->actingAs($staff)->get(route('company.bookings.show', $other))->assertForbidden();
        $this->actingAs($staff)->post(route('company.bookings.status', $other), ['status' => 'cancelled'])->assertForbidden();

        // Lastnik vidi vse
        $this->actingAs($this->owner)->get(route('company.bookings.index'))
            ->assertInertia(fn ($page) => $page->where('bookings.total', 3));

        // Iskanje po oznaki in filter po statusu
        $this->actingAs($this->owner)->get(route('company.bookings.index', ['q' => strtolower($other->reference)]))
            ->assertInertia(fn ($page) => $page->where('bookings.total', 1));
        $this->actingAs($this->owner)->get(route('company.bookings.index', ['status' => 'cancelled']))
            ->assertInertia(fn ($page) => $page->where('bookings.total', 0));
    }

    public function test_status_change_resource_assignment_and_notes(): void
    {
        $booking = $this->book('Maja', '10:00');
        $this->book('Tina', '10:00');

        $this->actingAs($this->owner)->get(route('company.bookings.show', $booking))
            ->assertInertia(fn ($page) => $page
                ->component('company/bookings/show')
                ->where('can_edit', true)
                ->has('transitions', 3)
                ->has('resources', 2)
                ->has('history', 1));

        // Tina je ob 10:00 zasedena
        $this->actingAs($this->owner)
            ->patch(route('company.bookings.update', $booking), ['resource_id' => $this->resource('Tina')->id])
            ->assertSessionHasErrors('resource_id');
        $this->assertSame($this->resource('Maja')->id, $booking->fresh()?->resource_id);

        $this->actingAs($this->owner)
            ->patch(route('company.bookings.update', $booking), ['resource_id' => null, 'internal_notes' => 'Pokliče prej'])
            ->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertNull($booking->resource_id);
        $this->assertSame('Pokliče prej', $booking->internal_notes);

        $this->actingAs($this->owner)
            ->post(route('company.bookings.status', $booking), ['status' => 'completed'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->owner)
            ->post(route('company.bookings.status', $booking), ['status' => 'rejected'])
            ->assertSessionHasErrors('status');

        $this->assertSame(BookingStatus::Completed, $booking->fresh()?->status);
        $this->assertSame(
            [BookingEvent::CREATED, BookingEvent::RESOURCE, BookingEvent::NOTES, BookingEvent::STATUS],
            $booking->events()->pluck('event')->all(),
        );

        // Zaposleni (bookings.edit) lahko spremeni status svoje rezervacije
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);
        $own = $this->book('Maja', '13:00', $staff);
        $this->actingAs($staff)->post(route('company.bookings.status', $own), ['status' => 'cancelled', 'reason' => 'Bolezen'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Bolezen', $own->fresh()?->cancellation_reason);
    }

    public function test_calendar_shows_visible_bookings_and_closures(): void
    {
        $this->book('Maja', '10:00');
        $closure = new Closure(['resource_id' => $this->resource('Tina')->id, 'resource_type_id' => $this->salon->id, 'starts_at' => '2027-03-04 00:00', 'ends_at' => '2027-03-05 00:00']);
        $closure->company_id = $this->company->id;
        $closure->save();

        $this->actingAs($this->owner)->get(route('company.bookings.calendar', ['date' => '2027-03-03']))
            ->assertInertia(fn ($page) => $page
                ->component('company/bookings/calendar')
                ->where('from', '2027-03-01')
                ->where('to', '2027-03-07')
                ->has('bookings', 1)
                ->has('resources', 2)
                ->has('closures', 1));

        $this->actingAs($this->owner)->get(route('company.bookings.calendar', ['view' => 'timeline', 'date' => '2027-03-10']))
            ->assertInertia(fn ($page) => $page->where('to', '2027-03-23')->has('bookings', 0));
    }

    public function test_calendar_day_and_month_views_show_resource_occupancy(): void
    {
        $this->book('Maja', '10:00');
        // Izvedena rezervacija je še vedno v koledarju in šteje v zasedenost
        $this->book('Maja', '11:00')->forceFill(['status' => BookingStatus::Completed])->save();
        $closure = new Closure(['resource_id' => $this->resource('Tina')->id, 'resource_type_id' => $this->salon->id, 'starts_at' => '2027-03-03 12:00', 'ends_at' => '2027-03-03 16:00']);
        $closure->company_id = $this->company->id;
        $closure->save();
        $maja = $this->resource('Maja')->id;
        $tina = $this->resource('Tina')->id;

        // Sreda 8–16: Maja 2 × 30 min od 480, Tina 4 ure zaprta
        $this->actingAs($this->owner)->get(route('company.bookings.calendar', ['view' => 'day', 'date' => '2027-03-03']))
            ->assertInertia(fn ($page) => $page
                ->where('from', '2027-03-03')
                ->where('to', '2027-03-03')
                ->has('bookings', 2)
                ->where('resources.0.windows', [['08:00', '16:00']])
                ->where('occupancy.2027-03-03', [
                    ['key' => 'r'.$maja, 'resource_id' => $maja, 'type_id' => null, 'count' => 2, 'booked' => 60, 'open' => 480],
                    ['key' => 'r'.$tina, 'resource_id' => $tina, 'type_id' => null, 'count' => 0, 'booked' => 0, 'open' => 240],
                ]));

        // Mesec: celi tedni od ponedeljka 1. 3. do nedelje 4. 4.; nedelja je zaprta
        $this->actingAs($this->owner)->get(route('company.bookings.calendar', ['view' => 'month', 'date' => '2027-03-17']))
            ->assertInertia(fn ($page) => $page
                ->where('from', '2027-03-01')
                ->where('to', '2027-04-04')
                ->has('occupancy', 35)
                ->where('occupancy.2027-03-07.0.open', 0)
                ->where('occupancy.2027-03-03.0.booked', 60));
    }

    public function test_calendar_day_view_shows_timeslot_sessions_with_seats(): void
    {
        $classes = BookingPresets::apply($this->company, 'group_classes');
        $pilates = Timeslot::query()->where('resource_type_id', $classes->id)->where('name', 'Pilates')->firstOrFail();
        app(BookingService::class)->create($classes, [
            'timeslot_id' => $pilates->id,
            'date' => '2027-03-02',
            'quantity' => 2,
            'customer_name' => 'Ana Novak',
            'customer_email' => 'ana@example.test',
        ], $this->owner);

        // Torek: Pilates 19–20 z 2 od 10 mest; jutranje joge ob torkih ni
        $this->actingAs($this->owner)->get(route('company.bookings.calendar', ['view' => 'day', 'date' => '2027-03-02', 'type' => $classes->id]))
            ->assertInertia(fn ($page) => $page
                ->has('sessions', 1)
                ->where('sessions.0.name', 'Pilates')
                ->where('sessions.0.starts_at', '2027-03-02T19:00')
                ->where('sessions.0.booked', 2)
                ->where('sessions.0.capacity', 10)
                ->where('occupancy.2027-03-02', [
                    ['key' => 't'.$classes->id, 'resource_id' => null, 'type_id' => $classes->id, 'count' => 1, 'booked' => 2, 'open' => 10],
                ]));
    }

    public function test_closure_can_cancel_affected_bookings(): void
    {
        $affected = $this->book('Maja', '10:00');
        $untouched = $this->book('Tina', '11:00');

        $this->actingAs($this->owner)->get(route('company.schedule.index'))
            ->assertInertia(fn ($page) => $page
                ->component('company/schedule/index')
                ->where('can_edit', true)
                ->has('types', 1)
                ->has('resources', 2));

        $closure = [
            'resource_id' => $this->resource('Maja')->id,
            'all_day' => true,
            'starts_at' => '2027-03-03',
            'ends_at' => '2027-03-03',
            'reason' => 'Dopust',
        ];

        $this->actingAs($this->owner)->getJson(route('company.closures.affected', $closure))
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('can_cancel', true)
            ->assertJsonPath('bookings.0.reference', $affected->reference)
            ->assertJsonPath('bookings.0.when', '3. 3. 2027 10:00–10:30');

        $this->actingAs($this->owner)->post(route('company.closures.store'), $closure + ['cancel_bookings' => true])
            ->assertSessionHasNoErrors();

        $saved = Closure::query()->sole();
        $this->assertSame($this->salon->id, $saved->resource_type_id);
        $this->assertSame('2027-03-03 00:00', $saved->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2027-03-04 00:00', $saved->ends_at->format('Y-m-d H:i'));

        $this->assertSame(BookingStatus::Cancelled, $affected->fresh()?->status);
        $this->assertSame('Dopust', $affected->fresh()?->cancellation_reason);
        $this->assertSame(BookingStatus::Confirmed, $untouched->fresh()?->status);

        $this->actingAs($this->owner)->delete(route('company.closures.destroy', $saved))->assertRedirect();
        $this->assertSame(0, Closure::query()->count());
    }

    public function test_staff_cannot_manage_closures(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        $this->actingAs($staff)->get(route('company.schedule.index'))
            ->assertInertia(fn ($page) => $page->where('can_edit', false));
        $this->actingAs($staff)->post(route('company.closures.store'), [
            'all_day' => true, 'starts_at' => '2027-03-03', 'ends_at' => '2027-03-03',
        ])->assertForbidden();
    }

    public function test_records_of_other_companies_are_not_reachable(): void
    {
        $other = $this->createCompany();
        $otherSalon = BookingPresets::apply($other, 'hairdresser', true, ['name' => 'Tuji salon']);
        $otherBooking = app(BookingService::class)->create($otherSalon, [
            'service_id' => Service::withoutGlobalScopes()->where('resource_type_id', $otherSalon->id)->value('id'),
            'date' => '2027-03-03',
            'time' => '10:00',
            'customer_name' => 'Tuja stranka',
            'customer_email' => 'tuja@example.test',
        ], null);
        $otherResource = Resource::withoutGlobalScopes()->where('resource_type_id', $otherSalon->id)->firstOrFail();
        $otherClosure = new Closure(['starts_at' => '2027-03-03 00:00', 'ends_at' => '2027-03-04 00:00']);
        $otherClosure->company_id = $other->id;
        $otherClosure->save();

        $this->actingAs($this->owner)->get(route('company.bookings.show', $otherBooking))->assertNotFound();
        $this->actingAs($this->owner)->post(route('company.bookings.status', $otherBooking), ['status' => 'cancelled'])->assertNotFound();
        $this->actingAs($this->owner)->getJson(route('company.bookings.availability', [
            'resourceType' => $otherSalon->slug, 'service_id' => 1, 'from' => '2027-03-03', 'to' => '2027-03-03',
        ]))->assertNotFound();
        $this->actingAs($this->owner)->post(route('company.bookings.store'), ['resource_type' => $otherSalon->slug])->assertNotFound();
        $this->actingAs($this->owner)->delete(route('company.closures.destroy', $otherClosure))->assertNotFound();

        $this->actingAs($this->owner)->post(route('company.closures.store'), [
            'resource_id' => $otherResource->id, 'all_day' => true, 'starts_at' => '2027-03-03', 'ends_at' => '2027-03-03',
        ])->assertSessionHasErrors('resource_id');

        $this->actingAs($this->owner)->get(route('company.bookings.index'))
            ->assertInertia(fn ($page) => $page->where('bookings.total', 0));
        $this->assertSame(BookingStatus::Confirmed, $otherBooking->fresh()?->status);
    }
}

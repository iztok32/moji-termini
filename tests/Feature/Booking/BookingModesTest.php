<?php

namespace Tests\Feature\Booking;

use App\Authorization\RoleTemplates;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Company;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\Service;
use App\Models\Timeslot;
use App\Models\User;
use App\Services\Booking\BookingException;
use App\Services\Booking\BookingService;
use App\Support\BookingPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Štirje načini rezervacije (termini, storitve, nočitve, urni najem) in skupna pravila.
 * Čas je zamrznjen na ponedeljek, 1. 3. 2027 ob 8:00.
 */
class BookingModesTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private Company $company;

    private BookingService $bookings;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-03-01 08:00:00');
        $this->company = $this->createCompany();
        $this->bookings = app(BookingService::class);
    }

    private function preset(string $key): ResourceType
    {
        $type = BookingPresets::apply($this->company, $key);

        // Igrišča v predlogi ne dovolijo gostov; testi rezervirajo kot gost
        if ($key === 'court') {
            $type->update(['allow_guests' => true]);
        }

        return $type;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function book(ResourceType $type, array $input, ?User $actor = null): Booking
    {
        return $this->bookings->create($type, $input + [
            'customer_name' => 'Ana Novak',
            'customer_email' => 'ana@example.test',
            'customer_phone' => '041 123 456',
        ], $actor);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function assertRejected(string $field, ResourceType $type, array $input, ?User $actor = null): void
    {
        try {
            $this->book($type, $input, $actor);
            $this->fail("Rezervacija bi morala pasti na polju {$field}.");
        } catch (BookingException $e) {
            $this->assertSame($field, $e->field, $e->getMessage());
        }
    }

    private function resource(ResourceType $type, string $name): Resource
    {
        return Resource::withoutGlobalScopes()->where('resource_type_id', $type->id)->where('name', $name)->firstOrFail();
    }

    // Storitve s trajanjem

    public function test_service_mode_offers_free_starts_and_assigns_free_hairdresser(): void
    {
        $type = $this->preset('hairdresser');
        $haircut = Service::withoutGlobalScopes()->where('resource_type_id', $type->id)->where('name', 'Moško striženje')->firstOrFail();

        $availability = $this->bookings->handler($type)->availability($type, [
            'service_id' => $haircut->id, 'from' => '2027-03-01', 'to' => '2027-03-01',
        ], false);

        // Delovni čas 8–16, rezervacija najmanj 60 minut vnaprej, korak 15 minut
        $slots = $availability['days'][0]['slots'];
        $this->assertSame('09:00', $slots[0]['time']);
        $this->assertSame('15:30', end($slots)['time']);
        $this->assertCount(2, $slots[0]['resource_ids']);

        $first = $this->book($type, ['service_id' => $haircut->id, 'date' => '2027-03-01', 'time' => '09:00'], null);
        $second = $this->book($type, ['service_id' => $haircut->id, 'date' => '2027-03-01', 'time' => '09:00', 'customer_email' => 'b@example.test']);

        $this->assertSame('Maja', $first->resource?->name);
        $this->assertSame('Tina', $second->resource?->name);
        $this->assertSame('18.00', $first->total_price);
        $this->assertSame(BookingStatus::Confirmed, $first->status);
        $this->assertSame($this->company->id, $first->company_id);

        $this->assertRejected('time', $type, ['service_id' => $haircut->id, 'date' => '2027-03-01', 'time' => '09:15', 'customer_email' => 'c@example.test']);
    }

    public function test_service_buffer_blocks_the_resource_after_the_service(): void
    {
        $type = $this->preset('hairdresser');
        $type->update(['resource_selection' => 'customer']);
        $maja = $this->resource($type, 'Maja');
        $services = Service::withoutGlobalScopes()->where('resource_type_id', $type->id)->pluck('id', 'name');

        // Žensko striženje 45 min + 15 min priprave: Maja je zasedena do 11:00
        $this->book($type, ['service_id' => $services['Žensko striženje'], 'resource_id' => $maja->id, 'date' => '2027-03-01', 'time' => '10:00']);

        $this->assertRejected('time', $type, ['service_id' => $services['Moško striženje'], 'resource_id' => $maja->id, 'date' => '2027-03-01', 'time' => '10:45', 'customer_email' => 'b@example.test']);
        $this->book($type, ['service_id' => $services['Moško striženje'], 'resource_id' => $maja->id, 'date' => '2027-03-01', 'time' => '11:00', 'customer_email' => 'b@example.test']);

        // Izven delovnega časa (ponedeljek do 16:00) in brez izbranega frizerja
        $this->assertRejected('time', $type, ['service_id' => $services['Barvanje'], 'resource_id' => $maja->id, 'date' => '2027-03-01', 'time' => '15:00']);
        $this->assertRejected('resource_id', $type, ['service_id' => $services['Barvanje'], 'date' => '2027-03-01', 'time' => '12:00']);
    }

    public function test_advance_window_applies_to_customers_but_not_to_staff(): void
    {
        $type = $this->preset('hairdresser');
        $serviceId = Service::withoutGlobalScopes()->where('resource_type_id', $type->id)->value('id');
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        // Najmanj 60 minut vnaprej: 8:30 je prezgodaj za stranko, osebje pa lahko vnese
        $this->assertRejected('time', $type, ['service_id' => $serviceId, 'date' => '2027-03-01', 'time' => '08:30']);
        $booking = $this->book($type, ['service_id' => $serviceId, 'date' => '2027-03-01', 'time' => '08:30'], $staff);

        $this->assertNull($booking->user_id);
        $this->assertSame('Ana Novak', $booking->customer_name);
        $this->assertSame($staff->id, $booking->created_by_user_id);
    }

    // Termini s kapaciteto

    public function test_timeslot_mode_requires_a_free_horse_and_respects_capacity(): void
    {
        $type = $this->preset('riding');
        $slot = Timeslot::withoutGlobalScopes()->where('resource_type_id', $type->id)->where('name', 'Začetniki')->firstOrFail();
        $customers = User::factory()->count(4)->create();
        $horses = Resource::withoutGlobalScopes()->where('resource_type_id', $type->id)->orderBy('display_order')->get();

        // Gost brez računa ne more rezervirati, ker tip ne dovoli gostov
        $this->assertRejected('auth', $type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02', 'resource_id' => $horses[0]->id]);
        // Termin poteka ob torkih in četrtkih
        $this->assertRejected('timeslot_id', $type, ['timeslot_id' => $slot->id, 'date' => '2027-03-03', 'resource_id' => $horses[0]->id], $customers[0]);
        // Konja izbere stranka
        $this->assertRejected('resource_id', $type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02'], $customers[0]);

        $booking = $this->book($type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02', 'resource_id' => $horses[0]->id], $customers[0]);
        $this->assertSame('2027-03-02 17:00', $booking->starts_at->format('Y-m-d H:i'));
        $this->assertSame($customers[0]->id, $booking->user_id);
        $this->assertSame($customers[0]->email, $booking->customer_email);

        // Isti konj je zaseden, ista stranka se ne more prijaviti dvakrat
        $this->assertRejected('resource_id', $type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02', 'resource_id' => $horses[0]->id], $customers[1]);
        $this->assertRejected('booking', $type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02', 'resource_id' => $horses[1]->id], $customers[0]);

        $this->book($type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02', 'resource_id' => $horses[1]->id], $customers[1]);
        $this->book($type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02', 'resource_id' => $horses[2]->id], $customers[2]);

        // Kapaciteta 3 je zapolnjena
        $occurrence = collect($this->bookings->handler($type)->availability($type, ['from' => '2027-03-02', 'to' => '2027-03-02'], false)['occurrences'])
            ->firstWhere('timeslot_id', $slot->id);
        $this->assertSame('full', $occurrence['status']);
        $this->assertSame(0, $occurrence['remaining']);
        $this->assertRejected('timeslot_id', $type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02', 'resource_id' => $horses[0]->id], $customers[3]);
    }

    public function test_cancelled_booking_frees_the_place(): void
    {
        $type = $this->preset('group_classes');
        $slot = Timeslot::withoutGlobalScopes()->where('resource_type_id', $type->id)->where('name', 'Pilates')->firstOrFail();
        $slot->update(['capacity' => 2]);

        // Dvorano dodeli osebje kasneje, zato vir ni potreben; ena rezervacija lahko zasede 2 mesti
        $booking = $this->book($type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02', 'quantity' => 2]);
        $this->assertNull($booking->resource_id);
        $this->assertSame('24.00', $booking->total_price);
        $this->assertRejected('timeslot_id', $type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02', 'customer_email' => 'b@example.test']);

        $this->bookings->cancel($booking, null, 'Bolezen');
        $this->assertSame(BookingStatus::Cancelled, $booking->refresh()->status);

        $this->book($type, ['timeslot_id' => $slot->id, 'date' => '2027-03-02', 'customer_email' => 'b@example.test']);
    }

    // Dnevi / nočitve

    public function test_nightly_mode_books_rooms_by_nights(): void
    {
        $type = $this->preset('hotel');
        $room = $this->resource($type, 'Dvoposteljna soba 101');

        $booking = $this->book($type, ['resource_id' => $room->id, 'start_date' => '2027-03-10', 'end_date' => '2027-03-12', 'quantity' => 2]);
        $this->assertSame('2027-03-10 14:00', $booking->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2027-03-12 11:00', $booking->ends_at->format('Y-m-d H:i'));
        $this->assertSame('178.00', $booking->total_price);

        // Prekrivanje je zavrnjeno, prihod na dan odhoda prejšnjega gosta pa je mogoč
        $this->assertRejected('start_date', $type, ['resource_id' => $room->id, 'start_date' => '2027-03-11', 'end_date' => '2027-03-13', 'customer_email' => 'b@example.test']);
        $this->book($type, ['resource_id' => $room->id, 'start_date' => '2027-03-12', 'end_date' => '2027-03-14', 'customer_email' => 'b@example.test']);

        // Največ 2 osebi v sobi, odhod mora biti po prihodu
        $this->assertRejected('quantity', $type, ['resource_id' => $room->id, 'start_date' => '2027-03-20', 'end_date' => '2027-03-21', 'quantity' => 3]);
        $this->assertRejected('end_date', $type, ['resource_id' => $room->id, 'start_date' => '2027-03-20', 'end_date' => '2027-03-20']);

        $blocked = collect($this->bookings->handler($type)->availability($type, ['from' => '2027-03-09', 'to' => '2027-03-14'], false)['resources'])
            ->firstWhere('id', $room->id)['blocked'];
        $this->assertSame(['2027-03-10', '2027-03-11', '2027-03-12', '2027-03-13'], $blocked);
    }

    public function test_day_rental_counts_days_and_waits_for_approval(): void
    {
        $type = $this->preset('car_rental');
        $car = $this->resource($type, 'VW Golf');

        // Najem od srede do petka = 3 dni; tip zahteva potrditev
        $booking = $this->book($type, ['resource_id' => $car->id, 'start_date' => '2027-03-03', 'end_date' => '2027-03-05']);
        $this->assertSame('135.00', $booking->total_price);
        $this->assertSame('2027-03-05 18:00', $booking->ends_at->format('Y-m-d H:i'));
        $this->assertSame(BookingStatus::Pending, $booking->status);

        $staff = $this->memberOf($this->company, RoleTemplates::MANAGER);
        $this->bookings->changeStatus($booking, BookingStatus::Confirmed, $staff);
        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
        $this->assertNotNull($booking->confirmed_at);
        $this->assertSame(['created', 'status'], $booking->events()->pluck('event')->all());

        // Potrjene ni mogoče vrniti v čakanje
        $this->expectException(BookingException::class);
        $this->bookings->changeStatus($booking, BookingStatus::Pending, $staff);
    }

    // Urni najem

    public function test_hourly_mode_books_courts_within_working_hours(): void
    {
        $type = $this->preset('court');
        $court = $this->resource($type, 'Igrišče 1');

        $booking = $this->book($type, ['resource_id' => $court->id, 'date' => '2027-03-01', 'start_time' => '10:00', 'end_time' => '12:00']);
        $this->assertSame('30.00', $booking->total_price);

        $this->assertRejected('start_time', $type, ['resource_id' => $court->id, 'date' => '2027-03-01', 'start_time' => '11:00', 'end_time' => '12:00', 'customer_email' => 'b@example.test']);
        // Največ 3 ure, samo v delovnem času (ponedeljek do 22:00), v korakih po 60 minut
        $this->assertRejected('end_time', $type, ['resource_id' => $court->id, 'date' => '2027-03-01', 'start_time' => '13:00', 'end_time' => '17:00']);
        $this->assertRejected('start_time', $type, ['resource_id' => $court->id, 'date' => '2027-03-01', 'start_time' => '21:00', 'end_time' => '23:00']);
        $this->assertRejected('end_time', $type, ['resource_id' => $court->id, 'date' => '2027-03-01', 'start_time' => '13:00', 'end_time' => '14:30']);

        $starts = collect($this->bookings->handler($type)->availability($type, ['date' => '2027-03-01'], false)['resources'])
            ->firstWhere('id', $court->id)['starts'];
        $this->assertSame(['time' => '09:00', 'max_end' => '10:00'], collect($starts)->firstWhere('time', '09:00'));
        $this->assertNull(collect($starts)->firstWhere('time', '10:00'));
        $this->assertSame('15:00', collect($starts)->firstWhere('time', '12:00')['max_end']);
    }

    public function test_company_closure_blocks_all_bookings(): void
    {
        $type = $this->preset('court');
        $court = $this->resource($type, 'Igrišče 1');

        Closure::create([
            'company_id' => $this->company->id,
            'starts_at' => '2027-03-01 00:00',
            'ends_at' => '2027-03-02 00:00',
            'reason' => 'Praznik',
        ]);

        $this->assertRejected('start_time', $type, ['resource_id' => $court->id, 'date' => '2027-03-01', 'start_time' => '10:00', 'end_time' => '11:00']);
        $this->book($type, ['resource_id' => $court->id, 'date' => '2027-03-02', 'start_time' => '10:00', 'end_time' => '11:00']);
    }

    public function test_bookings_of_another_company_do_not_affect_availability(): void
    {
        $type = $this->preset('court');
        $other = BookingPresets::apply($this->createCompany(), 'court');
        $other->update(['allow_guests' => true]);

        $this->book($other, ['resource_id' => $this->resource($other, 'Igrišče 1')->id, 'date' => '2027-03-01', 'start_time' => '10:00', 'end_time' => '11:00']);
        $booking = $this->book($type, ['resource_id' => $this->resource($type, 'Igrišče 1')->id, 'date' => '2027-03-01', 'start_time' => '10:00', 'end_time' => '11:00']);

        $this->assertSame($this->company->id, $booking->company_id);
        // Vir drugega podjetja ni na voljo v tem tipu
        $this->assertRejected('resource_id', $type, ['resource_id' => $this->resource($other, 'Igrišče 2')->id, 'date' => '2027-03-01', 'start_time' => '12:00', 'end_time' => '13:00']);
    }
}

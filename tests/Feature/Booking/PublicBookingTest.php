<?php

namespace Tests\Feature\Booking;

use App\Authorization\RoleTemplates;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Company;
use App\Models\ResourceType;
use App\Models\Service;
use App\Models\User;
use App\Support\BookingPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Javna rezervacija na strani podjetja (/{slug}), ogled in odpoved z žetonom, Moje rezervacije.
 * Čas je zamrznjen na ponedeljek, 1. 3. 2027 ob 8:00; frizerski salon dela v sredo 8–16.
 */
class PublicBookingTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private Company $company;

    private ResourceType $salon;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-03-01 08:00:00');
        $this->company = $this->createCompany(name: 'Salon Lepota');
        $this->salon = BookingPresets::apply($this->company, 'hairdresser');
    }

    private function serviceId(): int
    {
        return (int) Service::withoutGlobalScopes()->where('resource_type_id', $this->salon->id)->where('name', 'Moško striženje')->value('id');
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(string $time = '10:00', array $extra = []): array
    {
        return [
            'service_id' => $this->serviceId(),
            'date' => '2027-03-03',
            'time' => $time,
        ] + $extra;
    }

    /**
     * @return array<string, string>
     */
    private function guest(): array
    {
        return ['customer_name' => 'Gost Gostič', 'customer_email' => 'gost@example.test', 'customer_phone' => '041 000 000'];
    }

    public function test_company_page_lists_active_offer(): void
    {
        BookingPresets::apply($this->company, 'court')->update(['is_active' => false]);

        $this->get('/salon-lepota')
            ->assertInertia(fn ($page) => $page
                ->component('site/company')
                ->where('company.name', 'Salon Lepota')
                ->has('types', 1)
                ->where('types.0.slug', $this->salon->slug));

        $this->get('/ne-obstaja')->assertNotFound();

        $this->company->update(['is_active' => false]);
        $this->get('/salon-lepota')->assertNotFound();
    }

    public function test_application_routes_are_not_shadowed_by_company_pages(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/my-bookings')->assertRedirect('/login');
        $this->get('/settings/profile')->assertRedirect('/login');
    }

    public function test_guest_books_and_manages_booking_with_token(): void
    {
        $this->get("/salon-lepota/{$this->salon->slug}")
            ->assertInertia(fn ($page) => $page
                ->component('site/book')
                ->where('type.slug', $this->salon->slug)
                ->where('requires_login', false)
                ->where('customer', null)
                ->has('services', 3)
                ->where('last_bookable_date', '2027-04-30'));

        $this->getJson("/salon-lepota/{$this->salon->slug}/availability?service_id={$this->serviceId()}&from=2027-03-03&to=2027-03-03")
            ->assertOk()
            ->assertJsonPath('days.0.slots.0.time', '08:00');

        $response = $this->post("/salon-lepota/{$this->salon->slug}", $this->payload() + $this->guest());

        $booking = Booking::withoutGlobalScopes()->sole();
        $response->assertRedirect($booking->manageUrl());
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertNull($booking->user_id);
        $this->assertSame('gost@example.test', $booking->customer_email);

        // Brez žetona ali z napačnim žetonom rezervacije ni
        $this->get("/booking/{$booking->reference}")->assertNotFound();
        $this->get("/booking/{$booking->reference}?token=napacen")->assertNotFound();

        $this->get($booking->manageUrl())
            ->assertInertia(fn ($page) => $page
                ->component('site/booking')
                ->where('booking.reference', $booking->reference)
                ->where('cancel_blocker', null)
                ->missing('booking.internal_notes'));

        $this->post("/booking/{$booking->reference}/cancel", ['token' => 'napacen'])->assertNotFound();
        $this->post("/booking/{$booking->reference}/cancel", ['token' => $booking->access_token, 'reason' => 'Bolezen'])
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()?->status);
        $this->assertSame('Bolezen', $booking->fresh()?->cancellation_reason);
    }

    public function test_guest_must_fill_contact_and_respect_rules(): void
    {
        $this->post("/salon-lepota/{$this->salon->slug}", $this->payload())
            ->assertSessionHasErrors(['customer_name', 'customer_email', 'customer_phone']);

        // Prepozno: najmanj 60 minut vnaprej, okno 60 dni
        $this->post("/salon-lepota/{$this->salon->slug}", ['date' => '2027-05-05'] + $this->payload() + $this->guest())
            ->assertSessionHasErrors('time');

        $this->salon->update(['allow_guests' => false]);
        $this->get("/salon-lepota/{$this->salon->slug}")
            ->assertInertia(fn ($page) => $page->where('requires_login', true));
        $this->post("/salon-lepota/{$this->salon->slug}", $this->payload() + $this->guest())
            ->assertSessionHasErrors('auth');

        $this->assertSame(0, Booking::withoutGlobalScopes()->count());
    }

    public function test_cancellation_window_applies_to_customers(): void
    {
        Carbon::setTestNow('2027-03-02 12:00:00');
        $this->post("/salon-lepota/{$this->salon->slug}", $this->payload() + $this->guest());
        $booking = Booking::withoutGlobalScopes()->sole();

        $this->get($booking->manageUrl())
            ->assertInertia(fn ($page) => $page->where('cancel_blocker', 'Rezervacijo je mogoče odpovedati najkasneje 24 ur pred začetkom.'));
        $this->post("/booking/{$booking->reference}/cancel", ['token' => $booking->access_token])
            ->assertSessionHasErrors('booking');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()?->status);
    }

    public function test_logged_in_customer_from_another_company_books_and_sees_my_bookings(): void
    {
        // Uporabnik je član drugega podjetja: scope njegovega aktivnega podjetja ne sme skriti ponudbe
        $other = $this->createCompany();
        $customer = $this->ownerOf($other);

        $this->actingAs($customer)->getJson("/salon-lepota/{$this->salon->slug}/availability?service_id={$this->serviceId()}&from=2027-03-03&to=2027-03-03")
            ->assertOk()
            ->assertJsonPath('days.0.slots.0.resource_ids.0', fn ($id) => is_int($id));

        $this->actingAs($customer)->get("/salon-lepota/{$this->salon->slug}")
            ->assertInertia(fn ($page) => $page
                ->has('resources', 2)
                ->has('services.0.resource_ids')
                ->where('customer.email', $customer->email));

        $this->actingAs($customer)->post("/salon-lepota/{$this->salon->slug}", $this->payload(extra: ['customer_phone' => '031 111 111']))
            ->assertSessionHasNoErrors();

        $booking = Booking::withoutGlobalScopes()->sole();
        $this->assertSame($customer->id, $booking->user_id);
        $this->assertSame($customer->name, $booking->customer_name);
        $this->assertSame($this->company->id, $booking->company_id);

        // Lastnik rezervacije jo vidi brez žetona
        $this->actingAs($customer)->get("/booking/{$booking->reference}")->assertOk();
        $this->actingAs(User::factory()->create())->get("/booking/{$booking->reference}")->assertNotFound();

        $this->actingAs($customer)->get('/my-bookings')
            ->assertInertia(fn ($page) => $page
                ->component('my-bookings')
                ->has('upcoming', 1)
                ->where('upcoming.0.reference', $booking->reference)
                ->where('upcoming.0.company.name', 'Salon Lepota')
                ->has('past', 0));
    }

    public function test_staff_books_as_customer_on_public_page(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        // Tudi član osebja na javni strani upošteva okno za stranke
        $this->actingAs($staff)->post("/salon-lepota/{$this->salon->slug}", ['date' => '2027-05-05'] + $this->payload())
            ->assertSessionHasErrors('time');

        $this->actingAs($staff)->post("/salon-lepota/{$this->salon->slug}", $this->payload())
            ->assertSessionHasNoErrors();

        $booking = Booking::withoutGlobalScopes()->sole();
        $this->assertSame($staff->id, $booking->user_id);
        $this->assertSame($staff->email, $booking->customer_email);
    }

    public function test_inactive_offer_is_visible_only_to_staff(): void
    {
        $this->salon->update(['is_active' => false]);

        $this->get("/salon-lepota/{$this->salon->slug}")->assertNotFound();
        $this->actingAs(User::factory()->create())->get("/salon-lepota/{$this->salon->slug}")->assertNotFound();
        $this->actingAs($this->ownerOf($this->company))->get("/salon-lepota/{$this->salon->slug}")->assertOk();

        // Ponudba drugega podjetja ni dosegljiva pod tem podjetjem
        $other = $this->createCompany(name: 'Drugi salon');
        $foreign = BookingPresets::apply($other, 'court');
        $this->get("/salon-lepota/{$foreign->slug}")->assertNotFound();
    }

    public function test_staff_sees_customer_link_on_booking_page(): void
    {
        $this->post("/salon-lepota/{$this->salon->slug}", $this->payload() + $this->guest());
        $booking = Booking::withoutGlobalScopes()->sole();

        $this->actingAs($this->ownerOf($this->company))->get(route('company.bookings.show', $booking))
            ->assertInertia(fn ($page) => $page->where('manage_url', $booking->manageUrl()));
    }
}

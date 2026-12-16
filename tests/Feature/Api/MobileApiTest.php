<?php

namespace Tests\Feature\Api;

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
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * API za mobilno aplikacijo (/api/v1): prijava z žetonom, imenik, rezervacija, moje rezervacije
 * in pregled za osebje. Čas je zamrznjen na ponedeljek, 1. 3. 2027; salon dela v sredo 8–16.
 */
class MobileApiTest extends TestCase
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

    private function offerUrl(string $suffix = ''): string
    {
        return "/api/v1/companies/salon-lepota/offers/{$this->salon->slug}{$suffix}";
    }

    private function book(string $time = '10:00'): Booking
    {
        $id = $this->postJson($this->offerUrl('/bookings'), [
            'service_id' => $this->serviceId(),
            'date' => '2027-03-03',
            'time' => $time,
        ])->assertCreated()->json('booking.id');

        return Booking::withoutGlobalScopes()->findOrFail($id);
    }

    public function test_login_issues_token_and_me_returns_user(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.test', 'password' => 'geslo-12345']);

        $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.test', 'password' => 'napacno', 'device_name' => 'test'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $token = $this->postJson('/api/v1/auth/login', ['email' => 'ANA@example.test', 'password' => 'geslo-12345', 'device_name' => 'iPhone'])
            ->assertOk()
            ->assertJsonPath('user.email', 'ana@example.test')
            ->json('token');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('user.id', $user->id);
        $this->assertSame(1, $user->tokens()->count());

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_login_requires_two_factor_code_when_enabled(): void
    {
        User::factory()->withTwoFactor()->create(['email' => 'ana@example.test', 'password' => 'geslo-12345']);
        $credentials = ['email' => 'ana@example.test', 'password' => 'geslo-12345', 'device_name' => 'test'];

        $this->postJson('/api/v1/auth/login', $credentials)
            ->assertUnprocessable()->assertJsonPath('two_factor', true)->assertJsonMissingPath('token');
        $this->postJson('/api/v1/auth/login', $credentials + ['code' => '000000'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/api/v1/auth/login', $credentials + ['recovery_code' => 'recovery-code-1'])
            ->assertOk()->assertJsonStructure(['token']);
    }

    public function test_register_creates_user_with_token(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Nova Stranka',
            'email' => 'nova@example.test',
            'password' => 'Geslo-za-test-123',
            'password_confirmation' => 'Geslo-za-test-123',
            'device_name' => 'Android',
        ])->assertCreated()->assertJsonPath('user.email_verified', false)->assertJsonStructure(['token']);

        $this->assertDatabaseHas('users', ['email' => 'nova@example.test']);
    }

    public function test_directory_and_offer_are_public(): void
    {
        $this->getJson('/api/v1/companies')->assertOk()->assertJsonPath('data.0.slug', 'salon-lepota');
        $this->getJson('/api/v1/companies?q=ne-obstaja')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/companies/salon-lepota')->assertOk()->assertJsonPath('types.0.slug', $this->salon->slug);
        $this->getJson($this->offerUrl())->assertOk()->assertJsonPath('type.booking_mode', 'service');

        $this->getJson($this->offerUrl('/availability?service_id='.$this->serviceId().'&from=2027-03-03&to=2027-03-03'))
            ->assertOk()->assertJsonPath('days.0.date', '2027-03-03');

        $this->company->update(['is_active' => false]);
        $this->getJson('/api/v1/companies/salon-lepota')->assertNotFound();
    }

    public function test_customer_books_lists_and_cancels(): void
    {
        $this->postJson($this->offerUrl('/bookings'), [])->assertUnauthorized();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $booking = $this->book();
        $this->assertSame($user->id, $booking->user_id);

        // Termin izven delovnega časa: napaka validacije, ne 500
        $this->postJson($this->offerUrl('/bookings'), ['service_id' => $this->serviceId(), 'date' => '2027-03-03', 'time' => '22:00'])
            ->assertUnprocessable();

        $this->getJson('/api/v1/my/bookings')->assertOk()
            ->assertJsonCount(1, 'upcoming')
            ->assertJsonPath('upcoming.0.company.slug', 'salon-lepota');

        $this->getJson("/api/v1/my/bookings/{$booking->reference}")->assertOk()->assertJsonPath('cancel_blocker', null);
        $this->postJson("/api/v1/my/bookings/{$booking->reference}/cancel")->assertOk()
            ->assertJsonPath('booking.status', BookingStatus::Cancelled->value);

        // Tuja rezervacija ne obstaja
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/my/bookings/{$booking->reference}")->assertNotFound();
    }

    public function test_staff_sees_company_bookings_and_changes_status(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $booking = $this->book();

        $owner = $this->ownerOf($this->company);
        Sanctum::actingAs($owner);

        $this->getJson('/api/v1/auth/me')->assertJsonPath('user.company.slug', 'salon-lepota');
        $this->getJson('/api/v1/company/bookings?from=2027-03-03&to=2027-03-03')->assertOk()
            ->assertJsonPath('data.0.reference', $booking->reference);
        $this->getJson("/api/v1/company/bookings/{$booking->reference}")->assertOk()->assertJsonPath('can_edit', true);

        $this->postJson("/api/v1/company/bookings/{$booking->reference}/status", ['status' => 'cancelled', 'reason' => 'Bolezen'])
            ->assertOk()->assertJsonPath('booking.status', 'cancelled');
    }

    public function test_customer_without_company_has_no_staff_access(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/company/bookings?from=2027-03-03&to=2027-03-03')->assertForbidden();
    }

    public function test_staff_without_edit_permission_cannot_change_status(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $booking = $this->book();

        Sanctum::actingAs($this->memberOf($this->company, RoleTemplates::STAFF));
        $this->postJson("/api/v1/company/bookings/{$booking->reference}/status", ['status' => 'cancelled'])->assertForbidden();
    }

    public function test_user_switches_only_to_own_companies(): void
    {
        $other = $this->createCompany(name: 'Drugo podjetje');
        $user = $this->memberOf($this->company, RoleTemplates::STAFF);
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/my/companies/{$other->id}/switch")->assertForbidden();

        $this->createCompany(name: 'Tretje', owner: $user);
        $third = Company::where('slug', 'tretje')->firstOrFail();
        $this->postJson("/api/v1/my/companies/{$third->id}/switch")->assertOk()->assertJsonPath('user.company.slug', 'tretje');
    }
}

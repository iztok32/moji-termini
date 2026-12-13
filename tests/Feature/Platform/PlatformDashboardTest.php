<?php

namespace Tests\Feature\Platform;

use App\Actions\Companies\CreateCompany;
use App\Models\Booking;
use App\Models\Plan;
use App\Models\User;
use App\Support\BookingPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Pregled platforme za superadmina.
 */
class PlatformDashboardTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    public function test_only_superadmin_sees_the_dashboard(): void
    {
        $this->get(route('platform.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('platform.dashboard'))->assertForbidden();
    }

    public function test_dashboard_shows_platform_figures(): void
    {
        $admin = User::factory()->superadmin()->create();

        Plan::byKey('pro')->update(['price_monthly' => 2490]);
        Plan::byKey('basic')->update(['price_monthly' => 990]);

        $salon = $this->createCompany('pro', null, 'Salon');
        $type = BookingPresets::apply($salon, 'hairdresser');
        $this->createCompany('basic', null, 'Studio'); // brez ponudbe
        $inactive = $this->createCompany('pro', null, 'Zaprto');
        $inactive->update(['is_active' => false]);
        // brez lastnika
        app(CreateCompany::class)->handle('Hotel', 'hotel', Plan::byKey('basic'), null);

        foreach ([now()->subDays(2), now()->subDays(40)] as $created) {
            $booking = new Booking([
                'resource_type_id' => $type->id,
                'customer_name' => 'Gost',
                'customer_email' => 'gost@example.com',
                'starts_at' => now()->addDays(3),
                'ends_at' => now()->addDays(3)->addHour(),
                'status' => 'pending',
            ]);
            $booking->company_id = $salon->id;
            $booking->created_at = $created;
            $booking->save();
        }

        $this->actingAs($admin)->get(route('platform.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('platform/dashboard')
                ->where('stats.companies', 4)
                ->where('stats.companies_active', 3)
                ->where('stats.mrr', 2490 + 990 + 990)
                ->where('stats.bookings_new', 1)
                ->where('stats.bookings_new_previous', 1)
                ->where('stats.bookings_upcoming', 2)
                ->where('stats.bookings_pending', 2)
                ->has('daily', 30)
                ->where('daily.27.bookings', 1)
                ->where('topCompanies.0.name', 'Salon')
                ->where('attention.without_owner.count', 1)
                ->where('attention.without_owner.items.0.name', 'Hotel')
                ->where('attention.without_offers.count', 2)
                ->where('plans', fn ($plans) => collect($plans)->firstWhere('key', 'pro')['companies'] === 1));
    }

    public function test_platform_menu_starts_with_the_overview(): void
    {
        $this->actingAs(User::factory()->superadmin()->create())->get(route('platform.dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('navigation.1.items.0.href', '/platform'));
    }
}

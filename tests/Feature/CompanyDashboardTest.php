<?php

namespace Tests\Feature;

use App\Authorization\RoleTemplates;
use App\Models\Booking;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\User;
use App\Support\BookingPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Nadzorna plošča podjetja: gradniki glede na načine rezervacij in pravice, podatki samo
 * aktivnega podjetja. Čas je zamrznjen na sredo, 3. 3. 2027 ob 9:00.
 */
class CompanyDashboardTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-03-03 09:00:00');
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function booking(ResourceType $type, string $start, string $end, array $extra = []): Booking
    {
        return Booking::create($extra + [
            'resource_type_id' => $type->id,
            'resource_id' => Resource::withoutGlobalScopes()->where('resource_type_id', $type->id)->orderBy('id')->value('id'),
            'customer_name' => 'Ana Novak',
            'customer_email' => 'ana@example.test',
            'starts_at' => $start,
            'ends_at' => $end,
            'status' => 'confirmed',
            'total_price' => 50,
        ]);
    }

    /**
     * @return list<string>
     */
    private function layoutKeys(User $user): array
    {
        $keys = [];
        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(function (AssertableInertia $page) use (&$keys) {
                $page->component('dashboard')->missing('widgets');
                $keys = array_column($page->toArray()['props']['layout'], 'key');
            });

        return $keys;
    }

    public function test_widgets_follow_booking_modes(): void
    {
        $salon = $this->createCompany(name: 'Salon');
        BookingPresets::apply($salon, 'hairdresser');
        $this->assertSame(
            ['onboarding', 'stats', 'agenda', 'trend', 'recent'],
            $this->layoutKeys($this->ownerOf($salon)),
        );

        $hotel = $this->createCompany(name: 'Hotel');
        BookingPresets::apply($hotel, 'hotel');
        $keys = $this->layoutKeys($this->ownerOf($hotel));
        $this->assertContains('stays', $keys);
        $this->assertNotContains('agenda', $keys);

        $club = $this->createCompany(name: 'Klub');
        BookingPresets::apply($club, 'court');
        BookingPresets::apply($club, 'group_classes');
        $keys = $this->layoutKeys($this->ownerOf($club));
        $this->assertContains('hourly', $keys);
        $this->assertContains('sessions', $keys);
    }

    public function test_stats_and_agenda_contain_only_active_company_data(): void
    {
        $company = $this->createCompany(name: 'Salon');
        $type = BookingPresets::apply($company, 'hairdresser');
        $this->booking($type, '2027-03-03 10:00', '2027-03-03 10:30');
        $this->booking($type, '2027-03-03 08:00', '2027-03-03 08:30', ['status' => 'completed']);
        $this->booking($type, '2027-03-05 10:00', '2027-03-05 10:30', ['status' => 'pending', 'total_price' => 30]);
        $this->booking($type, '2027-03-04 10:00', '2027-03-04 10:30', ['status' => 'cancelled']);
        // Prejšnji mesec: v primerjavo gre samo enako obdobje (1.–3. februar)
        $this->booking($type, '2027-02-02 10:00', '2027-02-02 10:30', ['status' => 'completed', 'total_price' => 40]);
        $this->booking($type, '2027-02-10 10:00', '2027-02-10 10:30', ['status' => 'completed', 'total_price' => 70]);

        // Drugo podjetje se ne sme poznati
        $other = $this->createCompany(name: 'Drugi');
        $otherType = BookingPresets::apply($other, 'hairdresser');
        $this->booking($otherType, '2027-03-03 11:00', '2027-03-03 11:30');

        $this->actingAs($this->ownerOf($company))->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->loadDeferredProps(fn (AssertableInertia $reload) => $reload
                    ->where('widgets.stats.today', 2)
                    ->where('widgets.stats.today_remaining', 1)
                    ->where('widgets.stats.pending', 1)
                    ->where('widgets.stats.week', 1)
                    // Od 1. do danes: 50 + 50; rezervacija 5. 3. je še pred nami
                    ->where('widgets.stats.revenue.current', 100)
                    ->where('widgets.stats.revenue.previous', 40)
                    ->where('widgets.stats.revenue.from', '2027-03-01')
                    ->where('widgets.stats.revenue.to', '2027-03-03')
                    ->where('widgets.stats.revenue.previous_from', '2027-02-01')
                    ->where('widgets.stats.revenue.previous_to', '2027-02-03')
                    ->where('widgets.agenda.is_today', true)
                    ->where('widgets.agenda.total', 2)
                    ->where('widgets.pending.total', 1)
                    ->where('widgets.pending.can_edit', true)
                    ->has('widgets.recent.items', 6)));
    }

    public function test_revenue_period_is_clamped_to_shorter_previous_month(): void
    {
        Carbon::setTestNow('2027-03-31 12:00:00');
        $company = $this->createCompany(name: 'Salon');
        $type = BookingPresets::apply($company, 'hairdresser');
        $this->booking($type, '2027-03-30 10:00', '2027-03-30 10:30');
        $this->booking($type, '2027-02-28 10:00', '2027-02-28 10:30', ['total_price' => 20]);

        $this->actingAs($this->ownerOf($company))->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->loadDeferredProps(fn (AssertableInertia $reload) => $reload
                    ->where('widgets.stats.revenue.previous', 20)
                    ->where('widgets.stats.revenue.previous_to', '2027-02-28')));
    }

    public function test_staff_sees_only_own_bookings_without_revenue_and_trend(): void
    {
        $company = $this->createCompany(name: 'Salon');
        $type = BookingPresets::apply($company, 'hairdresser');
        $staff = $this->memberOf($company, RoleTemplates::STAFF);
        $resources = Resource::withoutGlobalScopes()->where('resource_type_id', $type->id)->orderBy('id')->get();
        $resources[0]->update(['user_id' => $staff->id]);

        $this->booking($type, '2027-03-03 10:00', '2027-03-03 10:30', ['resource_id' => $resources[0]->id]);
        $this->booking($type, '2027-03-03 11:00', '2027-03-03 11:30', ['resource_id' => $resources[1]->id]);

        $keys = $this->layoutKeys($staff);
        $this->assertNotContains('trend', $keys);
        $this->assertNotContains('onboarding', $keys);

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->loadDeferredProps(fn (AssertableInertia $reload) => $reload
                    ->where('widgets.stats.today', 1)
                    ->where('widgets.stats.revenue', null)
                    ->has('widgets.agenda.columns', 1)
                    ->where('widgets.agenda.columns.0.id', $resources[0]->id)));
    }

    public function test_stays_show_arrivals_departures_and_occupancy(): void
    {
        $company = $this->createCompany(name: 'Hotel');
        $type = BookingPresets::apply($company, 'hotel');
        $this->booking($type, '2027-03-03 14:00', '2027-03-06 10:00', ['quantity' => 2]);
        $this->booking($type, '2027-03-01 14:00', '2027-03-03 10:00');

        $this->actingAs($this->ownerOf($company))->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->loadDeferredProps(fn (AssertableInertia $reload) => $reload
                    ->has('widgets.stays.arrivals.today', 1)
                    ->has('widgets.stays.departures.today', 1)
                    ->where('widgets.stays.occupied_tonight', 1)
                    ->where('widgets.stays.guests_tonight', 2)
                    ->where('widgets.stays.resources.0.stays.0.starts_at', '2027-03-03')));
    }

    public function test_onboarding_lists_missing_steps_for_new_company(): void
    {
        $company = $this->createCompany(name: 'Novo');

        $this->actingAs($this->ownerOf($company))->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.0.key', 'onboarding')
                ->loadDeferredProps(fn (AssertableInertia $reload) => $reload
                    ->where('widgets.onboarding.steps.0.key', 'offer')
                    ->where('widgets.onboarding.steps.0.done', false)));
    }

    public function test_lone_half_widget_becomes_full_width(): void
    {
        $company = $this->createCompany(name: 'Salon');
        BookingPresets::apply($company, 'hairdresser');

        $this->actingAs($this->ownerOf($company))->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.3', ['key' => 'trend', 'size' => 'half'])
                ->where('layout.4', ['key' => 'recent', 'size' => 'half']));

        // Čakajoče in nedavne v paru, trend sam na celo širino
        $type = ResourceType::withoutGlobalScopes()->where('company_id', $company->id)->firstOrFail();
        $type->update(['requires_approval' => true]);

        $this->actingAs($this->ownerOf($company))->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.2', ['key' => 'pending', 'size' => 'half'])
                ->where('layout.3', ['key' => 'recent', 'size' => 'half'])
                ->where('layout.5', ['key' => 'trend', 'size' => 'full']));
    }

    public function test_user_without_company_gets_empty_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('layout', []));
    }

    public function test_company_without_bookings_access_has_no_booking_widgets(): void
    {
        $company = $this->createCompany(name: 'Salon');
        BookingPresets::apply($company, 'hairdresser');
        $member = $this->memberOf($company, RoleTemplates::STAFF);
        // Vlogi odvzemi vse pravice
        $roleId = $member->companies()->first()?->membership->role_id;
        DB::table('role_permission')->where('role_id', $roleId)->delete();

        $this->assertNotContains('stats', $this->layoutKeys($member->fresh()));
    }
}

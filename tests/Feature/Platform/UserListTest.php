<?php

namespace Tests\Feature\Platform;

use App\Actions\Companies\AddMember;
use App\Authorization\RoleTemplates;
use App\Models\Booking;
use App\Models\Company;
use App\Models\User;
use App\Support\BookingPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Seznam uporabnikov v Platformi: filtri in razvrščanje.
 */
class UserListTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private User $admin;

    private Company $salon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superadmin()->create(['name' => 'Admin Admin', 'created_at' => '2026-01-10 10:00:00']);

        $owner = User::factory()->create(['name' => 'Bojan Lastnik', 'locale' => 'de']);
        $this->salon = $this->createCompany('pro', $owner, 'Salon');
        $staff = User::factory()->create(['name' => 'Cvetka Zaposlena', 'locale' => 'sl']);
        $this->addMember($this->salon, $staff, RoleTemplates::STAFF);

        // Stranka z dvema rezervacijama, brez podjetja
        $customer = User::factory()->unverified()->create(['name' => 'Darja Stranka']);
        $type = BookingPresets::apply($this->salon, 'hairdresser');
        foreach (['2026-12-20 10:00', '2026-12-21 10:00'] as $start) {
            $booking = new Booking([
                'resource_type_id' => $type->id,
                'user_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'starts_at' => $start,
                'ends_at' => $start,
            ]);
            $booking->company_id = $this->salon->id;
            $booking->save();
        }

        // Član drugega podjetja in tega
        $both = User::factory()->create(['name' => 'Ema Dvojna']);
        $this->addMember($this->salon, $both, RoleTemplates::MANAGER);
        $this->createCompany('basic', $both, 'Studio');
    }

    private function addMember(Company $company, User $user, string $role): void
    {
        app(AddMember::class)->handle($company, $user, $role);
    }

    /**
     * @param  array<string, string|int>  $query
     * @return list<string>
     */
    private function names(array $query = []): array
    {
        $names = [];

        $this->actingAs($this->admin)
            ->get(route('platform.users.index', $query))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$names) {
                $names = array_column($page->toArray()['props']['users']['data'], 'name');
            });

        return $names;
    }

    public function test_default_list_is_sorted_by_name(): void
    {
        $this->assertSame(['Admin Admin', 'Bojan Lastnik', 'Cvetka Zaposlena', 'Darja Stranka', 'Ema Dvojna'], $this->names());

        $this->actingAs($this->admin)
            ->get(route('platform.users.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.data.3.bookings_count', 2)
                ->where('users.data.1.locale', 'de')
                ->has('companies', 2));
    }

    public function test_membership_filters(): void
    {
        $this->assertSame(['Bojan Lastnik', 'Ema Dvojna'], $this->names(['membership' => 'owner']));
        $this->assertSame(['Cvetka Zaposlena', 'Ema Dvojna'], $this->names(['membership' => 'staff']));
        $this->assertSame(['Admin Admin', 'Darja Stranka'], $this->names(['membership' => 'none']));
        $this->assertSame(['Bojan Lastnik', 'Cvetka Zaposlena', 'Ema Dvojna'], $this->names(['membership' => 'any']));
    }

    public function test_company_filter_combines_with_role(): void
    {
        $studio = Company::where('slug', 'studio')->firstOrFail();

        $this->assertSame(['Ema Dvojna'], $this->names(['company' => $studio->id]));
        $this->assertSame(['Bojan Lastnik'], $this->names(['company' => $this->salon->id, 'membership' => 'owner']));
        $this->assertSame(['Cvetka Zaposlena', 'Ema Dvojna'], $this->names(['company' => $this->salon->id, 'membership' => 'staff']));
    }

    public function test_other_filters(): void
    {
        $this->assertSame(['Admin Admin'], $this->names(['superadmin' => 'yes']));
        $this->assertSame(['Darja Stranka'], $this->names(['verified' => 'no']));
        $this->assertSame(['Bojan Lastnik'], $this->names(['locale' => 'de']));
        // privzeti jezik zajame tudi uporabnike brez izbire
        $this->assertNotContains('Bojan Lastnik', $this->names(['locale' => 'sl']));
        $this->assertContains('Cvetka Zaposlena', $this->names(['locale' => 'sl']));
        $this->assertSame(['Admin Admin'], $this->names(['to' => '2026-01-31']));
        $this->assertSame(['Darja Stranka'], $this->names(['q' => 'STRANKA']));
    }

    public function test_sorting(): void
    {
        $this->assertSame('Ema Dvojna', $this->names(['sort' => 'companies'])[0]);
        $this->assertSame('Darja Stranka', $this->names(['sort' => 'bookings'])[0]);
        $this->assertSame('Admin Admin', $this->names(['sort' => 'created', 'dir' => 'asc'])[0]);
        $this->assertSame('Ema Dvojna', $this->names(['dir' => 'desc'])[0]);
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->admin)
            ->get(route('platform.users.index', ['sort' => 'password', 'locale' => 'fr']))
            ->assertSessionHasErrors(['sort', 'locale']);
    }
}

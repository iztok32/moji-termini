<?php

namespace Tests\Feature\Platform;

use App\Actions\Companies\CreateCompany;
use App\Authorization\RoleTemplates;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use App\Support\BookingPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Seznam podjetij v Platformi: filtri in razvrščanje.
 */
class CompanyListTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private User $admin;

    private Company $salon;

    private Company $studio;

    private Company $hotel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superadmin()->create();

        $this->salon = $this->createCompany('basic', User::factory()->create(['name' => 'Mojca Kovač', 'email' => 'mojca@example.com']), 'Salon Alfa');
        BookingPresets::apply($this->salon, 'hairdresser');

        $this->studio = $this->createCompany('pro', null, 'Studio Beta');
        $this->memberOf($this->studio, RoleTemplates::STAFF);
        $this->memberOf($this->studio, RoleTemplates::STAFF);
        BookingPresets::apply($this->studio, 'group_classes');
        BookingPresets::apply($this->studio, 'court');
        $this->studio->update(['is_active' => false]);

        // Brez lastnika: platforma ga je povabila, vabilo še ni sprejeto
        $this->hotel = app(CreateCompany::class)->handle('Hotel Gama', 'hotel-gama', Plan::byKey('business'), null);
    }

    /**
     * @param  array<string, string>  $query
     * @return list<string>
     */
    private function names(array $query = []): array
    {
        $names = [];

        $this->actingAs($this->admin)
            ->get(route('platform.companies.index', $query))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$names) {
                $names = array_column($page->toArray()['props']['companies']['data'], 'name');
            });

        return $names;
    }

    public function test_default_list_is_sorted_by_name_with_counts(): void
    {
        $this->assertSame(['Hotel Gama', 'Salon Alfa', 'Studio Beta'], $this->names());

        $this->actingAs($this->admin)
            ->get(route('platform.companies.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('companies.data.2.members_count', 3)
                ->where('companies.data.2.offers_count', 2)
                ->where('companies.data.0.owners', [])
                ->where('filters.sort', 'name')
                ->where('filters.dir', 'asc'));
    }

    public function test_filters(): void
    {
        $this->assertSame(['Salon Alfa'], $this->names(['plan' => 'basic']));
        $this->assertSame(['Studio Beta'], $this->names(['status' => 'inactive']));
        $this->assertSame(['Hotel Gama', 'Salon Alfa'], $this->names(['status' => 'active']));
        $this->assertSame(['Hotel Gama'], $this->names(['owner' => 'without']));
        $this->assertSame(['Salon Alfa', 'Studio Beta'], $this->names(['owner' => 'with']));
    }

    public function test_search_finds_companies_by_owner_name_and_email(): void
    {
        $this->assertSame(['Salon Alfa'], $this->names(['q' => 'kovač']));
        $this->assertSame(['Salon Alfa'], $this->names(['q' => 'MOJCA@example']));
        $this->assertSame(['Hotel Gama'], $this->names(['q' => 'gama']));
    }

    public function test_created_date_range(): void
    {
        $this->hotel->forceFill(['created_at' => '2026-01-15 10:00:00'])->save();

        $this->assertSame(['Hotel Gama'], $this->names(['to' => '2026-01-31']));
        $this->assertSame(['Salon Alfa', 'Studio Beta'], $this->names(['from' => '2026-02-01']));
    }

    public function test_sorting(): void
    {
        $this->assertSame(['Studio Beta', 'Salon Alfa', 'Hotel Gama'], $this->names(['sort' => 'members']));
        $this->assertSame(['Hotel Gama', 'Salon Alfa', 'Studio Beta'], $this->names(['sort' => 'offers', 'dir' => 'asc']));
        $this->assertSame(['Salon Alfa', 'Studio Beta', 'Hotel Gama'], $this->names(['sort' => 'plan']));
        $this->assertSame(['Hotel Gama', 'Studio Beta', 'Salon Alfa'], $this->names(['sort' => 'plan', 'dir' => 'desc']));
    }

    public function test_invalid_sort_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->get(route('platform.companies.index', ['sort' => 'password']))
            ->assertSessionHasErrors('sort');
    }
}

<?php

namespace Tests\Feature\Platform;

use App\Authorization\RoleTemplates;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

class PlatformAccessTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    public function test_every_platform_route_requires_superadmin(): void
    {
        $missing = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (str_starts_with((string) $route->getName(), 'platform.') && ! in_array('superadmin', $route->gatherMiddleware(), true)) {
                $missing[] = $route->getName();
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_company_owner_cannot_open_platform_pages(): void
    {
        $company = $this->createCompany();
        $owner = $this->ownerOf($company);

        $this->actingAs($owner)->get(route('platform.companies.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('platform.companies.edit', $company))->assertForbidden();
        $this->actingAs($owner)->get(route('platform.users.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('platform.modules.index'))->assertForbidden();
        $this->actingAs($owner)->put(route('platform.companies.update', $company), [
            'name' => 'X', 'slug' => 'xxx', 'plan' => 'business', 'is_active' => true,
        ])->assertForbidden();
        $this->actingAs($owner)->patch(route('platform.users.update', $owner), ['is_superadmin' => true])->assertForbidden();
        $this->assertFalse($owner->refresh()->is_superadmin);
    }

    public function test_superadmin_sees_platform_pages(): void
    {
        $company = $this->createCompany(name: 'Salon');
        $this->memberOf($company, RoleTemplates::STAFF);
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)->get(route('platform.companies.index'))
            ->assertInertia(fn ($page) => $page
                ->component('platform/companies/index')
                ->where('companies.data.0.name', 'Salon')
                ->where('companies.data.0.members_count', 2)
                ->has('companies.data.0.owners', 1));

        $this->actingAs($admin)->get(route('platform.companies.edit', $company))
            ->assertInertia(fn ($page) => $page->component('platform/companies/edit')->has('members', 2)->has('modules', 10));

        $this->actingAs($admin)->get(route('platform.users.index', ['q' => $this->ownerOf($company)->email]))
            ->assertInertia(fn ($page) => $page
                ->component('platform/users/index')
                ->has('users.data', 1)
                ->where('users.data.0.memberships.0.company', 'Salon'));

        $this->actingAs($admin)->get(route('platform.modules.index'))
            ->assertInertia(fn ($page) => $page
                ->component('platform/modules/index')
                ->where('modules.6.key', 'website')
                ->where('modules.6.plans', ['pro', 'business']));
    }

    public function test_platform_menu_for_superadmin(): void
    {
        $this->actingAs(User::factory()->superadmin()->create())->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('navigation.1.label', 'Platforma')
                ->where('navigation.1.items.0.title', 'Pregled')
                ->where('navigation.1.items.1.title', 'Podjetja')
                ->where('navigation.1.items.3.title', 'Paketi'));
    }
}

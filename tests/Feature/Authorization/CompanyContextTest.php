<?php

namespace Tests\Feature\Authorization;

use App\Actions\Companies\AddMember;
use App\Authorization\CompanyContextResolver;
use App\Authorization\RoleTemplates;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

class CompanyContextTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    public function test_missing_active_company_falls_back_to_first_accessible_and_is_saved(): void
    {
        $user = User::factory()->create();
        $b = $this->createCompany(name: 'B podjetje');
        $a = $this->createCompany(name: 'A podjetje');
        app(AddMember::class)->handle($b, $user, RoleTemplates::STAFF);
        app(AddMember::class)->handle($a, $user, RoleTemplates::STAFF);
        $user->forceFill(['current_company_id' => null])->save();

        $context = app(CompanyContextResolver::class)->for($user);

        $this->assertSame($a->id, $context->company?->id);
        $this->assertSame($a->id, $user->refresh()->current_company_id);
    }

    public function test_active_company_without_membership_is_replaced(): void
    {
        $company = $this->createCompany();
        $foreign = $this->createCompany();
        $user = $this->memberOf($company, RoleTemplates::STAFF);
        $user->forceFill(['current_company_id' => $foreign->id])->save();

        $this->assertSame($company->id, app(CompanyContextResolver::class)->for($user)->company?->id);
    }

    public function test_deactivated_member_has_no_company(): void
    {
        $company = $this->createCompany();
        $user = $this->memberOf($company, RoleTemplates::STAFF);
        $company->members()->updateExistingPivot($user->id, ['is_active' => false]);

        $this->assertNull(app(CompanyContextResolver::class)->for($user)->company);
    }

    public function test_superadmin_is_not_placed_into_a_company_automatically(): void
    {
        $this->createCompany();

        $this->assertNull(app(CompanyContextResolver::class)->for(User::factory()->superadmin()->create())->company);
    }

    public function test_user_can_switch_only_to_companies_where_they_are_an_active_member(): void
    {
        $company = $this->createCompany();
        $other = $this->createCompany();
        $inactive = $this->createCompany();
        $user = $this->memberOf($company, RoleTemplates::STAFF);
        app(AddMember::class)->handle($inactive, $user, RoleTemplates::STAFF);
        $inactive->members()->updateExistingPivot($user->id, ['is_active' => false]);

        $this->actingAs($user)->post(route('companies.switch', $other))->assertForbidden();
        $this->actingAs($user)->post(route('companies.switch', $inactive))->assertForbidden();
        $this->assertSame($company->id, $user->refresh()->current_company_id);
    }

    public function test_superadmin_can_enter_any_company(): void
    {
        $company = $this->createCompany();
        $company->update(['is_active' => false]);
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)->post(route('companies.switch', $company))->assertRedirect(route('dashboard'));

        $this->assertSame($company->id, app(CompanyContextResolver::class)->for($admin->refresh())->company?->id);
    }

    public function test_company_routes_require_an_active_company(): void
    {
        Route::middleware(['web', 'auth', 'company'])->get('/_test/company', fn () => 'ok');

        $company = $this->createCompany();

        $this->actingAs(User::factory()->create())->get('/_test/company')->assertRedirect(route('dashboard'));
        $this->actingAs($this->memberOf($company, RoleTemplates::STAFF))->get('/_test/company')->assertOk();
    }

    public function test_shared_props_contain_company_role_companies_and_permissions(): void
    {
        $company = $this->createCompany(name: 'Salon');
        $user = $this->memberOf($company, RoleTemplates::STAFF);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('auth.company.name', 'Salon')
                ->where('auth.company.role.name', RoleTemplates::STAFF)
                ->where('auth.companies.0.id', $company->id)
                ->where('auth.permissions', RoleTemplates::staffPermissions())
                ->where('navigation.0.items.0.title', 'Nadzorna plošča'));
    }
}

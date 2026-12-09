<?php

namespace Tests\Feature\Authorization;

use App\Actions\Companies\AddMember;
use App\Authorization\ModuleRegistry;
use App\Authorization\RoleTemplates;
use App\Enums\RoleType;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

class PermissionMatrixTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function templates(): array
    {
        $cases = [];

        foreach ([RoleTemplates::OWNER, RoleTemplates::MANAGER, RoleTemplates::STAFF] as $role) {
            foreach (['basic', 'pro', 'business'] as $plan) {
                $cases["{$role} / {$plan}"] = [$role, $plan];
            }
        }

        return $cases;
    }

    /**
     * Vsaka pravica iz registra za vsako predlogo vloge in vsak paket.
     */
    #[DataProvider('templates')]
    public function test_role_templates_grant_exactly_their_permissions(string $roleName, string $planKey): void
    {
        $company = $this->createCompany($planKey);
        $plan = Plan::byKey($planKey);
        $user = $roleName === RoleTemplates::OWNER ? $this->ownerOf($company) : $this->memberOf($company, $roleName);

        $template = collect(RoleTemplates::all())->firstWhere('name', $roleName);
        $planModules = ModuleRegistry::modulesForPlan($plan);

        foreach (ModuleRegistry::permissions() as $permission) {
            $inPlan = in_array(ModuleRegistry::moduleOf($permission), $planModules, true);
            $granted = $template['type'] === RoleType::Owner || in_array($permission, $template['permissions'], true);

            $this->assertSame($inPlan && $granted, $user->can($permission), "{$roleName} / {$planKey}: {$permission}");
        }
    }

    public function test_superadmin_has_every_permission_even_without_a_company(): void
    {
        $user = User::factory()->superadmin()->create();

        foreach (ModuleRegistry::permissions() as $permission) {
            $this->assertTrue($user->can($permission), $permission);
        }
    }

    public function test_inactive_membership_grants_nothing(): void
    {
        $company = $this->createCompany();
        $user = $this->memberOf($company, RoleTemplates::MANAGER);
        $company->members()->updateExistingPivot($user->id, ['is_active' => false]);

        $this->assertFalse($user->can('bookings.view'));
    }

    public function test_inactive_company_grants_nothing_even_to_its_owner(): void
    {
        $company = $this->createCompany();
        $owner = $this->ownerOf($company);
        $company->update(['is_active' => false]);

        $this->assertFalse($owner->can('bookings.view'));
    }

    public function test_user_without_company_has_no_permissions(): void
    {
        $this->assertFalse(User::factory()->create()->can('bookings.view'));
    }

    public function test_custom_role_grants_only_assigned_permissions(): void
    {
        $company = $this->createCompany();
        $role = Role::factory()->create(['company_id' => $company->id]);
        $role->syncPermissions(['customers.view', 'customers.export']);
        $user = $this->memberOf($company, $role->name);

        $this->assertTrue($user->can('customers.export'));
        $this->assertFalse($user->can('customers.edit'));
        $this->assertFalse($user->can('bookings.view'));
    }

    public function test_module_override_enables_and_disables_modules_regardless_of_plan(): void
    {
        $company = $this->createCompany('basic');
        $owner = $this->ownerOf($company);
        $company->setModule('website', true);
        $company->setModule('billing', false);

        $this->assertTrue($owner->can('website.edit'));
        $this->assertFalse($owner->can('billing.view'));
    }

    public function test_stored_permission_of_a_module_outside_the_plan_is_ignored(): void
    {
        $company = $this->createCompany('basic');
        $role = Role::factory()->create(['company_id' => $company->id]);
        $role->syncPermissions(['website.edit']);

        $this->assertFalse($this->memberOf($company, $role->name)->can('website.edit'));
    }

    public function test_permissions_apply_to_the_active_company_only(): void
    {
        $user = User::factory()->create();
        $own = $this->createCompany(owner: $user, name: 'A Lastno');
        $other = $this->createCompany(name: 'B Drugo');
        app(AddMember::class)->handle($other, $user, RoleTemplates::STAFF);

        $this->assertSame($own->id, $user->refresh()->current_company_id);
        $this->assertTrue($user->can('billing.view'));

        $this->actingAs($user)->post(route('companies.switch', $other))->assertRedirect(route('dashboard'));

        $this->assertFalse($user->refresh()->can('billing.view'));
        $this->assertTrue($user->can('bookings.view'));
    }

    public function test_unknown_permission_throws_outside_production(): void
    {
        $this->expectException(LogicException::class);

        User::factory()->create()->can('bookings.fly');
    }

    public function test_policy_abilities_are_not_treated_as_permissions(): void
    {
        $this->assertFalse(User::factory()->create()->can('update', User::factory()->create()));
        $this->assertTrue(User::factory()->superadmin()->create()->can('update', User::factory()->create()));
    }

    public function test_unknown_permission_cannot_be_stored_on_a_role(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Role::factory()->create()->syncPermissions(['bookings.fly']);
    }
}

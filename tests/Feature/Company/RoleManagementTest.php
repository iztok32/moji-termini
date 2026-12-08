<?php

namespace Tests\Feature\Company;

use App\Authorization\RoleTemplates;
use App\Enums\RoleType;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = $this->createCompany();
        $this->owner = $this->ownerOf($this->company);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function customRole(array $permissions, string $name = 'Vodja izmene'): Role
    {
        $role = Role::factory()->create(['company_id' => $this->company->id, 'name' => $name]);
        $role->syncPermissions($permissions);

        return $role;
    }

    private function role(string $name): Role
    {
        return $this->company->roles()->where('name', $name)->firstOrFail();
    }

    public function test_roles_page_requires_roles_view(): void
    {
        $this->actingAs($this->memberOf($this->company, RoleTemplates::STAFF))
            ->get(route('company.roles.index'))->assertForbidden();

        $this->actingAs($this->owner)->get(route('company.roles.index'))
            ->assertInertia(fn ($page) => $page
                ->component('company/roles/index')
                ->has('roles', 3)
                ->where('selected.name', RoleTemplates::OWNER)
                ->where('selected.can_edit', false)
                ->where('can_manage', true));
    }

    public function test_manager_can_view_but_not_manage_roles(): void
    {
        $manager = $this->memberOf($this->company, RoleTemplates::MANAGER);

        $this->actingAs($manager)->get(route('company.roles.index'))->assertOk();
        $this->actingAs($manager)->post(route('company.roles.store'), ['name' => 'X', 'permissions' => []])->assertForbidden();
    }

    public function test_owner_creates_a_custom_role(): void
    {
        $this->actingAs($this->owner)
            ->post(route('company.roles.store'), [
                'name' => 'Receptor',
                'description' => 'Sprejem strank',
                'permissions' => ['bookings.view', 'customers.view'],
            ])
            ->assertRedirect();

        $role = $this->role('Receptor');
        $this->assertSame(RoleType::Custom, $role->type);
        $this->assertSame(['bookings.view', 'customers.view'], $role->storedPermissions());
    }

    public function test_role_names_are_unique_per_company_ignoring_case(): void
    {
        $this->actingAs($this->owner)
            ->post(route('company.roles.store'), ['name' => 'zaposleni', 'permissions' => []])
            ->assertSessionHasErrors('name');

        // Drugo podjetje lahko ima vlogo z istim imenom
        $other = $this->createCompany();
        $this->actingAs($this->ownerOf($other))
            ->post(route('company.roles.store'), ['name' => 'Receptor', 'permissions' => []]);
        $this->actingAs($this->owner)
            ->post(route('company.roles.store'), ['name' => 'Receptor', 'permissions' => []])
            ->assertSessionHasNoErrors();
    }

    public function test_unknown_permission_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('company.roles.store'), ['name' => 'X', 'permissions' => ['bookings.fly']])
            ->assertSessionHasErrors('permissions.0');
    }

    public function test_actor_can_change_only_permissions_they_have(): void
    {
        $lead = $this->customRole(['roles.view', 'roles.manage', 'bookings.view', 'bookings.edit']);
        $actor = $this->memberOf($this->company, $lead->name);
        $target = $this->customRole(['billing.view', 'bookings.view'], 'Računovodja');

        // Dodajanje pravice, ki je akter nima
        $this->actingAs($actor)->put(route('company.roles.update', $target), [
            'name' => 'Računovodja', 'permissions' => ['billing.view', 'bookings.view', 'billing.manage'],
        ])->assertSessionHasErrors('permissions');

        // Odvzem pravice, ki je akter nima
        $this->actingAs($actor)->put(route('company.roles.update', $target), [
            'name' => 'Računovodja', 'permissions' => ['bookings.view'],
        ])->assertSessionHasErrors('permissions');

        // Sprememba lastnih pravic, tuje ostanejo
        $this->actingAs($actor)->put(route('company.roles.update', $target), [
            'name' => 'Računovodja', 'permissions' => ['billing.view', 'bookings.view', 'bookings.edit'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['billing.view', 'bookings.edit', 'bookings.view'], $target->storedPermissions());
    }

    public function test_own_role_and_owner_role_cannot_be_edited(): void
    {
        $lead = $this->customRole(['roles.view', 'roles.manage']);
        $actor = $this->memberOf($this->company, $lead->name);

        $this->actingAs($actor)->put(route('company.roles.update', $lead), [
            'name' => $lead->name, 'permissions' => ['roles.view', 'roles.manage', 'bookings.view'],
        ])->assertSessionHasErrors('role');

        $this->actingAs($this->owner)->put(route('company.roles.update', $this->role(RoleTemplates::OWNER)), [
            'name' => 'Šef', 'permissions' => [],
        ])->assertSessionHasErrors('role');
    }

    public function test_role_of_another_company_is_not_found(): void
    {
        $foreign = $this->createCompany()->roles()->where('type', 'custom')->first()
            ?? Role::factory()->create(['company_id' => $this->createCompany()->id]);

        $this->actingAs($this->owner)
            ->put(route('company.roles.update', $foreign->id), ['name' => 'X', 'permissions' => []])
            ->assertNotFound();
        $this->actingAs($this->owner)->delete(route('company.roles.destroy', $foreign->id))->assertNotFound();
    }

    public function test_delete_rules(): void
    {
        $this->actingAs($this->owner)
            ->delete(route('company.roles.destroy', $this->role(RoleTemplates::STAFF)))
            ->assertSessionHasErrors('role');

        $used = $this->customRole(['bookings.view']);
        $this->memberOf($this->company, $used->name);
        $this->actingAs($this->owner)->delete(route('company.roles.destroy', $used))->assertSessionHasErrors('role');

        $unused = $this->customRole([], 'Prazna');
        $this->actingAs($this->owner)->delete(route('company.roles.destroy', $unused))->assertSessionHasNoErrors();
        $this->assertNull(Role::withoutGlobalScopes()->find($unused->id));
    }

    public function test_menu_preview_shows_the_selected_roles_menu(): void
    {
        $this->actingAs($this->owner)
            ->get(route('company.roles.index', ['role' => $this->role(RoleTemplates::STAFF)->id]))
            ->assertInertia(fn ($page) => $page
                ->where('selected.name', RoleTemplates::STAFF)
                ->where('selected.can_edit', true)
                ->where('selected.menu_preview', [
                    ['title' => 'Rezervacije', 'href' => '/company/bookings', 'icon' => 'calendar'],
                    ['title' => 'Ponudba', 'href' => '/company/offer', 'icon' => 'list'],
                    ['title' => 'Urnik', 'href' => '/company/schedule', 'icon' => 'clock'],
                ]));

        $this->actingAs($this->owner)
            ->get(route('company.roles.index', ['role' => $this->role(RoleTemplates::MANAGER)->id]))
            ->assertInertia(fn ($page) => $page
                ->where('selected.menu_preview.0.title', 'Rezervacije')
                ->where('selected.menu_preview.1.title', 'Ponudba')
                ->where('selected.menu_preview.2.title', 'Urnik')
                ->where('selected.menu_preview.3.title', 'Zaposleni')
                ->where('selected.menu_preview.4.title', 'Vloge in pravice'));
    }
}

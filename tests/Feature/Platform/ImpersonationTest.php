<?php

namespace Tests\Feature\Platform;

use App\Actions\Companies\AddMember;
use App\Authorization\RoleTemplates;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use App\Services\Audit;
use App\Services\Impersonation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Prevzem pogleda: superadmin vidi aplikacijo kot drug uporabnik in se vrne na svoj račun.
 */
class ImpersonationTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private User $admin;

    private Company $company;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superadmin()->create(['name' => 'Ana Admin']);
        $this->company = $this->createCompany('pro', null, 'Salon');
        $this->staff = $this->memberOf($this->company, RoleTemplates::STAFF);
    }

    private function impersonateStaff(): void
    {
        $this->actingAs($this->admin)
            ->post(route('platform.users.impersonate', $this->staff))
            ->assertRedirect(route('dashboard'));
    }

    public function test_superadmin_sees_the_app_as_the_user(): void
    {
        $this->impersonateStaff();

        $this->assertAuthenticatedAs($this->staff);
        $this->assertSame($this->admin->id, session(Impersonation::SESSION_KEY));

        $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.id', $this->staff->id)
            ->where('auth.company.id', $this->company->id)
            ->where('auth.company.role.type', 'system')
            ->where('impersonator.name', 'Ana Admin'));

        // Pravice so uporabnikove, ne superadminove
        $this->get(route('platform.dashboard'))->assertForbidden();
        $this->get(route('company.roles.index'))->assertForbidden();
        $this->get(route('company.bookings.index'))->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'superadmin.impersonation_started',
            'user_id' => $this->admin->id,
            'subject_id' => $this->staff->id,
        ]);
    }

    public function test_leaving_returns_the_superadmin(): void
    {
        $this->impersonateStaff();

        $this->post(route('impersonation.leave'))->assertRedirect(route('platform.users.index'));

        $this->assertAuthenticatedAs($this->admin);
        $this->assertFalse(session()->has(Impersonation::SESSION_KEY));
        $this->get(route('platform.dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('impersonator', null));
        $this->assertDatabaseHas('audit_logs', ['action' => 'superadmin.impersonation_ended', 'user_id' => $this->admin->id]);
    }

    public function test_leaving_returns_to_the_platform_page_where_impersonation_started(): void
    {
        $page = route('platform.companies.edit', $this->company);

        $this->actingAs($this->admin)->from($page)->post(route('platform.users.impersonate', $this->staff));

        $this->post(route('impersonation.leave'))->assertRedirect($page);
    }

    public function test_logout_while_impersonating_returns_the_superadmin(): void
    {
        $this->impersonateStaff();

        $this->post(route('logout'))->assertRedirect(route('platform.users.index'));

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_sensitive_account_actions_are_blocked(): void
    {
        $this->impersonateStaff();
        $email = $this->staff->email;

        $this->from(route('profile.edit'))
            ->patch(route('profile.update'), ['name' => 'Spremenjeno', 'email' => 'drugi@example.com'])
            ->assertRedirect(route('profile.edit'));
        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect();
        $this->put(route('user-password.update'), [
            'current_password' => 'password', 'password' => 'NovoGeslo123!', 'password_confirmation' => 'NovoGeslo123!',
        ])->assertRedirect();
        $this->get(route('security.edit'))->assertRedirect();

        // Povezava računa Google bi superadminov Google povezala z uporabnikom
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        $location = $this->get(route('social.redirect', 'google'))->headers->get('Location');
        $this->assertStringNotContainsString('accounts.google.com', (string) $location);

        $this->staff->refresh();
        $this->assertSame($email, $this->staff->email);
        $this->assertNotSame('Spremenjeno', $this->staff->name);
        $this->assertAuthenticatedAs($this->staff);
    }

    public function test_actions_during_impersonation_name_the_superadmin_in_the_audit_log(): void
    {
        $this->impersonateStaff();
        $this->get(route('dashboard'));

        $log = Audit::record('company.updated', $this->company, 'Preizkus');

        $this->assertSame($this->staff->id, $log->user_id);
        $this->assertSame("Ana Admin → {$this->staff->name}", $log->user_name);
    }

    public function test_cannot_impersonate_superadmins_or_self(): void
    {
        $other = User::factory()->superadmin()->create();

        $this->actingAs($this->admin)->post(route('platform.users.impersonate', $other))->assertForbidden();
        $this->actingAs($this->admin)->post(route('platform.users.impersonate', $this->admin))->assertForbidden();
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_only_superadmin_can_impersonate(): void
    {
        $this->actingAs($this->staff)
            ->post(route('platform.users.impersonate', $this->ownerOf($this->company)))
            ->assertForbidden();

        $this->assertSame(0, AuditLog::where('action', 'superadmin.impersonation_started')->count());
    }

    public function test_impersonation_opens_in_the_chosen_company_and_restores_it_afterwards(): void
    {
        // Zaposleni je član dveh podjetij, aktivno ima prvo
        $other = $this->createCompany('basic', null, 'Studio');
        app(AddMember::class)->handle($other, $this->staff, RoleTemplates::MANAGER);
        $this->staff->forceFill(['current_company_id' => $this->company->id])->save();

        $this->actingAs($this->admin)
            ->post(route('platform.users.impersonate', $this->staff), ['company' => $other->id])
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('auth.company.id', $other->id)
            ->where('auth.company.role.name', 'Upravitelj'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'superadmin.impersonation_started', 'company_id' => $other->id]);

        $this->post(route('impersonation.leave'));

        $this->assertSame($this->company->id, $this->staff->refresh()->current_company_id);
    }

    public function test_company_is_ignored_when_user_is_not_its_member(): void
    {
        $other = $this->createCompany('basic', null, 'Studio');

        $this->actingAs($this->admin)
            ->post(route('platform.users.impersonate', $this->staff), ['company' => $other->id]);

        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('auth.company.id', $this->company->id));
    }

    public function test_company_members_are_listed_by_role_for_impersonation(): void
    {
        $inactive = $this->memberOf($this->company, RoleTemplates::STAFF);
        $this->company->members()->updateExistingPivot($inactive->id, ['is_active' => false]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('platform.companies.impersonation-targets', $this->company))
            ->assertOk()
            ->assertJsonPath('company_active', true)
            ->assertJsonPath('roles.0.role', 'Lastnik')
            ->assertJsonPath('roles.1.members.0.id', $this->staff->id);

        $this->assertCount(2, $response->json('roles'));
        $this->assertCount(1, $response->json('roles.1.members'));

        $this->actingAs($this->staff)
            ->getJson(route('platform.companies.impersonation-targets', $this->company))
            ->assertForbidden();
    }

    public function test_impersonation_ends_when_superadmin_role_is_revoked(): void
    {
        $this->impersonateStaff();
        $this->admin->forceFill(['is_superadmin' => false])->save();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}

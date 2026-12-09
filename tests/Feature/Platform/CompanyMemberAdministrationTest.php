<?php

namespace Tests\Feature\Platform;

use App\Authorization\RoleTemplates;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use App\Notifications\CompanyInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Superadmin ureja zaposlene in vabila podjetja v Platformi, ne da bi bil član podjetja.
 */
class CompanyMemberAdministrationTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private User $admin;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->superadmin()->create();
        $this->company = $this->createCompany();
        $this->owner = $this->ownerOf($this->company);
    }

    private function role(string $name): Role
    {
        return Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('name', $name)->firstOrFail();
    }

    private function membership(User $user): Membership
    {
        return Membership::query()->where('company_id', $this->company->id)->where('user_id', $user->id)->firstOrFail();
    }

    public function test_company_page_lists_members_with_roles(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        $this->actingAs($this->admin)->get(route('platform.companies.edit', $this->company))
            ->assertInertia(fn (Assert $page) => $page
                ->has('members', 2)
                ->has('roles', 3)
                ->where('members.1.user_id', $staff->id)
                ->where('members.1.role_id', $this->role(RoleTemplates::STAFF)->id));
    }

    public function test_superadmin_changes_role_and_access(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);
        $manager = $this->role(RoleTemplates::MANAGER);

        $this->actingAs($this->admin)
            ->patch(route('platform.companies.members.update', [$this->company, $staff->id]), ['role_id' => $manager->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($manager->id, $this->membership($staff)->role_id);

        $this->actingAs($this->admin)
            ->patch(route('platform.companies.members.update', [$this->company, $staff->id]), ['is_active' => false])
            ->assertSessionHasNoErrors();
        $this->assertFalse($this->membership($staff)->is_active);

        $log = AuditLog::query()->where('action', 'member.deactivated')->firstOrFail();
        $this->assertSame($this->company->id, $log->company_id);
        $this->assertSame($this->admin->id, $log->user_id);
    }

    public function test_superadmin_can_make_another_owner_and_demote_the_first(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);
        $ownerRole = $this->role(RoleTemplates::OWNER);

        $this->actingAs($this->admin)
            ->patch(route('platform.companies.members.update', [$this->company, $staff->id]), ['role_id' => $ownerRole->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)
            ->patch(route('platform.companies.members.update', [$this->company, $this->owner->id]), ['role_id' => $this->role(RoleTemplates::STAFF)->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($ownerRole->id, $this->membership($staff)->role_id);
    }

    public function test_last_active_owner_is_protected(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('platform.companies.members.update', [$this->company, $this->owner->id]), ['is_active' => false])
            ->assertSessionHasErrors('member');
        $this->actingAs($this->admin)
            ->delete(route('platform.companies.members.destroy', [$this->company, $this->owner->id]))
            ->assertSessionHasErrors('member');

        $this->assertTrue($this->membership($this->owner)->is_active);
    }

    public function test_superadmin_removes_a_member(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        $this->actingAs($this->admin)
            ->delete(route('platform.companies.members.destroy', [$this->company, $staff->id]))
            ->assertSessionHasNoErrors();

        $this->assertFalse(Membership::query()->where('company_id', $this->company->id)->where('user_id', $staff->id)->exists());
    }

    public function test_superadmin_invites_resends_and_cancels(): void
    {
        $role = $this->role(RoleTemplates::STAFF);

        $this->actingAs($this->admin)
            ->post(route('platform.companies.invitations.store', $this->company), ['email' => 'Nova@Example.com', 'role_id' => $role->id])
            ->assertSessionHasNoErrors();

        $invitation = Invitation::withoutGlobalScopes()->where('company_id', $this->company->id)->firstOrFail();
        $this->assertSame('nova@example.com', $invitation->email);
        Notification::assertSentTo(new AnonymousNotifiable, CompanyInvitation::class);

        $this->actingAs($this->admin)
            ->post(route('platform.companies.invitations.resend', [$this->company, $invitation->id]))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)
            ->delete(route('platform.companies.invitations.destroy', [$this->company, $invitation->id]))
            ->assertSessionHasNoErrors();

        $this->assertNull(Invitation::withoutGlobalScopes()->find($invitation->id));
    }

    public function test_records_of_another_company_are_not_found(): void
    {
        $other = $this->createCompany();
        $otherOwner = $this->ownerOf($other);
        $otherRole = Role::withoutGlobalScopes()->where('company_id', $other->id)->where('name', RoleTemplates::STAFF)->firstOrFail();
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        // Član drugega podjetja prek tega podjetja
        $this->actingAs($this->admin)
            ->patch(route('platform.companies.members.update', [$this->company, $otherOwner->id]), ['is_active' => false])
            ->assertNotFound();
        // Vloga drugega podjetja
        $this->actingAs($this->admin)
            ->patch(route('platform.companies.members.update', [$this->company, $staff->id]), ['role_id' => $otherRole->id])
            ->assertNotFound();
    }

    public function test_company_owner_cannot_use_platform_routes(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        $this->actingAs($this->owner)
            ->patch(route('platform.companies.members.update', [$this->company, $staff->id]), ['is_active' => false])
            ->assertForbidden();
    }
}

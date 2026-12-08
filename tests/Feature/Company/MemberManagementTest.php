<?php

namespace Tests\Feature\Company;

use App\Authorization\RoleTemplates;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use App\Notifications\CompanyInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->company = $this->createCompany();
        $this->owner = $this->ownerOf($this->company);
    }

    private function role(string $name): Role
    {
        return $this->company->roles()->where('name', $name)->firstOrFail();
    }

    private function membership(User $user): Membership
    {
        return Membership::query()->where('company_id', $this->company->id)->where('user_id', $user->id)->firstOrFail();
    }

    public function test_members_page_requires_members_view(): void
    {
        $this->actingAs($this->memberOf($this->company, RoleTemplates::STAFF))
            ->get(route('company.members.index'))->assertForbidden();

        $manager = $this->memberOf($this->company, RoleTemplates::MANAGER);

        $this->actingAs($manager)->get(route('company.members.index'))
            ->assertInertia(fn ($page) => $page
                ->component('company/members/index')
                ->has('members', 3)
                // Upravitelj ne more dodeliti lastnika
                ->where('assignable_roles', [
                    ['id' => $this->role(RoleTemplates::MANAGER)->id, 'name' => RoleTemplates::MANAGER],
                    ['id' => $this->role(RoleTemplates::STAFF)->id, 'name' => RoleTemplates::STAFF],
                ]));
    }

    public function test_invitation_is_sent_and_renewed_instead_of_duplicated(): void
    {
        $this->actingAs($this->owner)
            ->post(route('company.invitations.store'), ['email' => 'Nova@Example.com', 'role_id' => $this->role(RoleTemplates::STAFF)->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->owner)
            ->post(route('company.invitations.store'), ['email' => 'nova@example.com', 'role_id' => $this->role(RoleTemplates::MANAGER)->id])
            ->assertSessionHasNoErrors();

        $invitations = Invitation::withoutGlobalScopes()->get();
        $this->assertCount(1, $invitations);
        $this->assertSame('nova@example.com', $invitations[0]->email);
        $this->assertSame($this->role(RoleTemplates::MANAGER)->id, $invitations[0]->role_id);

        Notification::assertSentTimes(CompanyInvitation::class, 2);
        Notification::assertSentTo(new AnonymousNotifiable, CompanyInvitation::class,
            fn (CompanyInvitation $n, array $channels, AnonymousNotifiable $to) => $to->routes['mail'] === 'nova@example.com');
    }

    public function test_existing_member_cannot_be_invited(): void
    {
        $this->actingAs($this->owner)
            ->post(route('company.invitations.store'), ['email' => strtoupper($this->owner->email), 'role_id' => $this->role(RoleTemplates::STAFF)->id])
            ->assertSessionHasErrors('email');
    }

    public function test_manager_cannot_invite_owners_or_roles_with_more_permissions(): void
    {
        $manager = $this->memberOf($this->company, RoleTemplates::MANAGER);
        $billing = Role::factory()->create(['company_id' => $this->company->id, 'name' => 'Računovodja']);
        $billing->syncPermissions(['billing.view']);

        foreach ([$this->role(RoleTemplates::OWNER), $billing] as $role) {
            $this->actingAs($manager)
                ->post(route('company.invitations.store'), ['email' => 'x@example.com', 'role_id' => $role->id])
                ->assertSessionHasErrors('role_id');
        }

        $this->actingAs($manager)
            ->post(route('company.invitations.store'), ['email' => 'x@example.com', 'role_id' => Role::factory()->create()->id])
            ->assertSessionHasErrors('role_id');
    }

    public function test_change_role_rules(): void
    {
        $manager = $this->memberOf($this->company, RoleTemplates::MANAGER);
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        // Upravitelj spremeni vlogo zaposlenemu
        $this->actingAs($manager)
            ->patch(route('company.members.update', $staff->id), ['role_id' => $this->role(RoleTemplates::MANAGER)->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($this->role(RoleTemplates::MANAGER)->id, $this->membership($staff)->role_id);

        // … ne pa lastniku, sebi ali komu v lastnika
        $this->actingAs($manager)
            ->patch(route('company.members.update', $this->owner->id), ['role_id' => $this->role(RoleTemplates::STAFF)->id])
            ->assertSessionHasErrors('member');
        $this->actingAs($manager)
            ->patch(route('company.members.update', $manager->id), ['role_id' => $this->role(RoleTemplates::STAFF)->id])
            ->assertSessionHasErrors('member');
        $this->actingAs($manager)
            ->patch(route('company.members.update', $staff->id), ['role_id' => $this->role(RoleTemplates::OWNER)->id])
            ->assertSessionHasErrors('role_id');
    }

    public function test_company_always_keeps_an_active_owner(): void
    {
        $admin = User::factory()->superadmin()->create();
        $this->actingAs($admin)->post(route('companies.switch', $this->company));

        $this->actingAs($admin)
            ->patch(route('company.members.update', $this->owner->id), ['role_id' => $this->role(RoleTemplates::STAFF)->id])
            ->assertSessionHasErrors('member');
        $this->actingAs($admin)
            ->patch(route('company.members.update', $this->owner->id), ['is_active' => false])
            ->assertSessionHasErrors('member');
        $this->actingAs($admin)->delete(route('company.members.destroy', $this->owner->id))->assertSessionHasErrors('member');

        // Z drugim lastnikom je sprememba dovoljena
        $second = $this->memberOf($this->company, RoleTemplates::OWNER);
        $this->actingAs($second)
            ->patch(route('company.members.update', $this->owner->id), ['role_id' => $this->role(RoleTemplates::STAFF)->id])
            ->assertSessionHasNoErrors();
    }

    public function test_deactivated_member_loses_access_until_reactivated(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        $this->actingAs($this->owner)->patch(route('company.members.update', $staff->id), ['is_active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($this->membership($staff)->is_active);
        $this->actingAs($staff->refresh())->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('auth.company', null));

        $this->actingAs($this->owner)->patch(route('company.members.update', $staff->id), ['is_active' => true]);
        $this->actingAs($staff->refresh())->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('auth.company.id', $this->company->id));
    }

    public function test_removed_member_leaves_the_company(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        $this->actingAs($this->owner)->delete(route('company.members.destroy', $staff->id))->assertSessionHasNoErrors();

        $this->assertFalse(Membership::query()->where('user_id', $staff->id)->exists());
        $this->assertNull($staff->refresh()->current_company_id);
    }

    public function test_member_of_another_company_is_not_found(): void
    {
        $stranger = $this->memberOf($this->createCompany(), RoleTemplates::STAFF);

        $this->actingAs($this->owner)->patch(route('company.members.update', $stranger->id), ['is_active' => false])->assertNotFound();
        $this->actingAs($this->owner)->delete(route('company.members.destroy', $stranger->id))->assertNotFound();
    }

    public function test_invitation_of_another_company_cannot_be_cancelled(): void
    {
        $other = $this->createCompany();
        $otherOwner = $this->ownerOf($other);
        $this->actingAs($otherOwner)->post(route('company.invitations.store'), [
            'email' => 'x@example.com', 'role_id' => $other->roles()->where('name', RoleTemplates::STAFF)->value('id'),
        ]);
        $invitation = Invitation::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($this->owner)->delete(route('company.invitations.destroy', $invitation->id))->assertNotFound();
        $this->actingAs($otherOwner)->delete(route('company.invitations.destroy', $invitation->id))->assertSessionHasNoErrors();
        $this->assertSame(0, Invitation::withoutGlobalScopes()->count());
    }
}

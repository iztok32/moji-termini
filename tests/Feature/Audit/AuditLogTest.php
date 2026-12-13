<?php

namespace Tests\Feature\Audit;

use App\Authorization\RoleTemplates;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\Notifications\CompanyInvitation;
use App\Services\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->company = $this->createCompany(name: 'Salon');
        $this->owner = $this->ownerOf($this->company);
    }

    private function role(string $name): Role
    {
        return $this->company->roles()->where('name', $name)->firstOrFail();
    }

    /**
     * @return list<string>
     */
    private function actions(): array
    {
        /** @var list<string> */
        return AuditLog::query()->orderBy('id')->pluck('action')->all();
    }

    private function last(): AuditLog
    {
        return AuditLog::query()->latest('id')->firstOrFail();
    }

    public function test_role_changes_are_logged_with_permission_diff(): void
    {
        $this->actingAs($this->owner)->post(route('company.roles.store'), [
            'name' => 'Receptor', 'permissions' => ['bookings.view'],
        ]);
        $role = $this->role('Receptor');

        $this->actingAs($this->owner)->put(route('company.roles.update', $role), [
            'name' => 'Recepcija', 'permissions' => ['bookings.view', 'customers.view'],
        ]);
        $log = $this->last();
        $this->assertSame('role.updated', $log->action);
        $this->assertSame($this->company->id, $log->company_id);
        $this->assertSame($this->owner->id, $log->user_id);
        $this->assertSame('Spremenjena vloga Receptor.', $log->description);
        $this->assertSame([
            'name' => ['Receptor', 'Recepcija'],
            'permissions' => ['added' => ['customers.view'], 'removed' => []],
        ], $log->changes);

        // Shranjevanje brez sprememb se ne beleži
        $this->actingAs($this->owner)->put(route('company.roles.update', $role), [
            'name' => 'Recepcija', 'permissions' => ['bookings.view', 'customers.view'],
        ]);

        $this->actingAs($this->owner)->delete(route('company.roles.destroy', $role));
        $this->assertSame(['added' => [], 'removed' => ['bookings.view', 'customers.view']], $this->last()->changes['permissions'] ?? null);

        $this->assertSame(['role.created', 'role.updated', 'role.deleted'], $this->actions());
    }

    public function test_member_changes_are_logged(): void
    {
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);

        $this->actingAs($this->owner)->patch(route('company.members.update', $staff->id), ['role_id' => $this->role(RoleTemplates::MANAGER)->id]);
        $this->assertSame(['role' => [RoleTemplates::STAFF, RoleTemplates::MANAGER]], $this->last()->changes);
        $this->assertSame('user', $this->last()->subject_type);
        $this->assertSame($staff->id, $this->last()->subject_id);

        $this->actingAs($this->owner)->patch(route('company.members.update', $staff->id), ['is_active' => false]);
        $this->actingAs($this->owner)->patch(route('company.members.update', $staff->id), ['is_active' => false]);
        $this->actingAs($this->owner)->delete(route('company.members.destroy', $staff->id));

        $this->assertSame(['member.role_changed', 'member.deactivated', 'member.removed'], $this->actions());
        $this->assertStringContainsString($staff->email, $this->last()->description);
    }

    public function test_invitation_lifecycle_is_logged_and_joining_is_logged_as_the_new_member(): void
    {
        $staffRole = $this->role(RoleTemplates::STAFF)->id;
        $this->actingAs($this->owner)->post(route('company.invitations.store'), ['email' => 'a@example.com', 'role_id' => $staffRole]);
        $this->actingAs($this->owner)->post(route('company.invitations.store'), ['email' => 'a@example.com', 'role_id' => $staffRole]);
        $invitation = Invitation::withoutGlobalScopes()->firstOrFail();
        $this->actingAs($this->owner)->post(route('company.invitations.resend', $invitation));

        $token = null;
        Notification::assertSentTo(new AnonymousNotifiable, CompanyInvitation::class, function (CompanyInvitation $n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $newcomer = User::factory()->create(['email' => 'a@example.com']);
        $this->actingAs($newcomer)->post(route('invitations.accept', $token));

        $this->assertSame(['invitation.sent', 'invitation.resent', 'invitation.resent', 'member.joined'], $this->actions());
        $this->assertSame($newcomer->id, $this->last()->user_id);

        $this->actingAs($this->owner)->post(route('company.invitations.store'), ['email' => 'b@example.com', 'role_id' => $staffRole]);
        $this->actingAs($this->owner)->delete(route('company.invitations.destroy', Invitation::withoutGlobalScopes()->where('email', 'b@example.com')->firstOrFail()));
        $this->assertSame('invitation.cancelled', $this->last()->action);
    }

    public function test_platform_changes_and_superadmin_entry_are_logged(): void
    {
        $admin = User::factory()->superadmin()->create();
        $user = User::factory()->create();

        $this->actingAs($admin)->put(route('platform.companies.update', $this->company), [
            'name' => 'Salon', 'slug' => $this->company->slug, 'plan' => 'basic', 'is_active' => true,
        ]);
        $this->assertSame(['plan' => ['business', 'basic']], $this->last()->changes);

        $this->actingAs($admin)->put(route('platform.companies.modules.update', $this->company), [
            'modules' => ['website' => 'on', 'billing' => 'plan'],
        ]);
        $this->assertSame(['website' => ['plan', 'on']], $this->last()->changes);

        $this->actingAs($admin)->patch(route('platform.users.update', $user), ['is_superadmin' => true]);
        $this->assertNull($this->last()->company_id);

        $this->actingAs($admin)->post(route('companies.switch', $this->company));
        $this->assertSame('superadmin.entered_company', $this->last()->action);
        $this->assertSame($this->company->id, $this->last()->company_id);

        // Navaden preklop člana se ne beleži
        $this->actingAs($this->owner)->post(route('companies.switch', $this->company));

        $this->assertSame(['company.updated', 'company.modules_updated', 'user.superadmin_granted', 'superadmin.entered_company'], $this->actions());
    }

    public function test_company_log_page_shows_only_own_company_and_requires_permission(): void
    {
        $other = $this->createCompany(name: 'Drugo');
        $this->actingAs($this->ownerOf($other))->post(route('company.roles.store'), ['name' => 'Tuja vloga', 'permissions' => []]);
        $this->actingAs($this->owner)->post(route('company.roles.store'), ['name' => 'Naša vloga', 'permissions' => []]);
        $this->actingAs($this->owner)->post(route('company.invitations.store'), ['email' => 'x@example.com', 'role_id' => $this->role(RoleTemplates::STAFF)->id]);

        $this->actingAs($this->memberOf($this->company, RoleTemplates::STAFF))
            ->get(route('company.audit.index'))->assertForbidden();

        $this->actingAs($this->owner)->get(route('company.audit.index'))
            ->assertInertia(fn ($page) => $page
                ->component('company/audit/index')
                ->has('logs.data', 2)
                ->where('logs.data.0.action', 'invitation.sent'));

        $this->actingAs($this->owner)->get(route('company.audit.index', ['group' => 'role']))
            ->assertInertia(fn ($page) => $page->has('logs.data', 1)->where('logs.data.0.description', 'Ustvarjena vloga Naša vloga.'));

        $this->actingAs($this->owner)->get(route('company.audit.index', ['q' => 'X@EXAMPLE']))
            ->assertInertia(fn ($page) => $page->has('logs.data', 1));

        // Upravitelj ima dnevnik po predlogi
        $this->actingAs($this->memberOf($this->company, RoleTemplates::MANAGER))->get(route('company.audit.index'))->assertOk();
    }

    public function test_platform_log_page_shows_all_companies_and_filters_by_company(): void
    {
        $other = $this->createCompany(name: 'Drugo');
        $this->actingAs($this->ownerOf($other))->post(route('company.roles.store'), ['name' => 'A', 'permissions' => []]);
        $this->actingAs($this->owner)->post(route('company.roles.store'), ['name' => 'B', 'permissions' => []]);
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($this->owner)->get(route('platform.audit.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('platform.audit.index'))
            ->assertInertia(fn ($page) => $page->component('platform/audit/index')->has('logs.data', 2)->where('company', null));

        $this->actingAs($admin)->get(route('platform.audit.index', ['company' => $other->id]))
            ->assertInertia(fn ($page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.company.name', 'Drugo')
                ->where('company.name', 'Drugo'));
    }

    public function test_platform_log_filters_platform_events_groups_and_dates(): void
    {
        $admin = User::factory()->superadmin()->create();
        Audit::record('plan.created', null, 'Ustvarjen paket Začetni.');
        $this->actingAs($this->owner)->post(route('company.roles.store'), ['name' => 'B', 'permissions' => []]);
        AuditLog::query()->where('action', 'role.created')->update(['created_at' => '2026-01-05 10:00:00']);

        // dogodki brez podjetja (paket) in skupina paketov
        $this->actingAs($admin)->get(route('platform.audit.index', ['company' => 'none']))
            ->assertInertia(fn ($page) => $page
                ->where('logs.data.0.action', 'plan.created')
                ->where('filters.company', 'none')
                ->where('company', null)
                ->has('companies'));
        $this->actingAs($admin)->get(route('platform.audit.index', ['group' => 'plan']))
            ->assertInertia(fn ($page) => $page->has('logs.data', 1)->where('filters.group', 'plan'));

        // obdobje
        $this->actingAs($admin)->get(route('platform.audit.index', ['to' => '2026-01-31']))
            ->assertInertia(fn ($page) => $page->has('logs.data', 1)->where('logs.data.0.action', 'role.created'));

        // na strani podjetja skupine paketov ni
        $this->actingAs($this->owner)->get(route('company.audit.index', ['group' => 'plan']))
            ->assertInertia(fn ($page) => $page->where('filters.group', '')->where('groups', fn ($groups) => ! collect($groups)->contains('value', 'plan')));
    }
}

<?php

namespace Tests\Feature\Platform;

use App\Authorization\RoleTemplates;
use App\Enums\Plan;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\CompanyInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

class CompanyAdministrationTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->superadmin()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function companyData(array $overrides = []): array
    {
        return [
            'name' => 'Frizerstvo Čeh',
            'slug' => 'frizerstvo-ceh',
            'plan' => 'pro',
            'owner_email' => 'lastnica@example.com',
            ...$overrides,
        ];
    }

    public function test_company_with_existing_user_gets_the_user_as_owner(): void
    {
        $owner = User::factory()->create(['email' => 'lastnica@example.com']);

        $this->actingAs($this->admin)->post(route('platform.companies.store'), $this->companyData(['owner_email' => 'Lastnica@Example.com']))
            ->assertRedirect();

        $company = Company::where('slug', 'frizerstvo-ceh')->firstOrFail();
        $this->assertSame(Plan::Pro, $company->plan);
        $this->assertTrue($owner->refresh()->can('settings.edit'));
        $this->assertSame($company->id, $owner->current_company_id);
        $this->assertCount(3, $company->roles);
        Notification::assertNothingSent();
    }

    public function test_company_for_a_new_owner_sends_an_owner_invitation(): void
    {
        $this->actingAs($this->admin)->post(route('platform.companies.store'), $this->companyData())->assertRedirect();

        $company = Company::where('slug', 'frizerstvo-ceh')->firstOrFail();
        $invitation = Invitation::withoutGlobalScopes()->where('company_id', $company->id)->firstOrFail();

        $this->assertSame(0, $company->members()->count());
        $this->assertSame('lastnica@example.com', $invitation->email);
        $this->assertTrue($invitation->role->isOwner());

        // Ko se registrira in sprejme, je lastnica
        $token = null;
        Notification::assertSentTo(new AnonymousNotifiable, CompanyInvitation::class, function (CompanyInvitation $n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $owner = User::factory()->create(['email' => 'lastnica@example.com']);
        $this->actingAs($owner)->post(route('invitations.accept', $token))->assertRedirect(route('dashboard'));
        $this->assertTrue($owner->refresh()->can('billing.manage'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSlugs(): array
    {
        return [
            'pot aplikacije' => ['dashboard'],
            'pot podjetja' => ['company'],
            'rezervirano' => ['www'],
            'šumniki' => ['čevlji'],
            'velike črke' => ['Salon'],
            'presledek' => ['moj salon'],
            'prekratko' => ['ab'],
            'vezaj na koncu' => ['salon-'],
        ];
    }

    #[DataProvider('invalidSlugs')]
    public function test_invalid_or_reserved_slugs_are_rejected(string $slug): void
    {
        $this->actingAs($this->admin)
            ->post(route('platform.companies.store'), $this->companyData(['slug' => $slug]))
            ->assertSessionHasErrors('slug');
    }

    public function test_slug_must_be_unique(): void
    {
        $this->createCompany(name: 'Frizerstvo Ceh');

        $this->actingAs($this->admin)
            ->post(route('platform.companies.store'), $this->companyData())
            ->assertSessionHasErrors('slug');
    }

    public function test_plan_change_and_deactivation_apply_immediately(): void
    {
        $company = $this->createCompany(Plan::Business);
        $owner = $this->ownerOf($company);

        $this->actingAs($this->admin)->put(route('platform.companies.update', $company), [
            'name' => $company->name, 'slug' => $company->slug, 'plan' => 'basic', 'is_active' => true,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($owner->refresh()->can('website.view'));

        $this->actingAs($this->admin)->put(route('platform.companies.update', $company), [
            'name' => $company->name, 'slug' => $company->slug, 'plan' => 'basic', 'is_active' => false,
        ])->assertSessionHasNoErrors();
        $this->actingAs($owner->refresh())->get(route('company.members.index'))->assertRedirect(route('dashboard'));
    }

    public function test_module_overrides(): void
    {
        $company = $this->createCompany(Plan::Basic);
        $owner = $this->ownerOf($company);

        $this->actingAs($this->admin)->put(route('platform.companies.modules.update', $company), [
            'modules' => ['website' => 'on', 'billing' => 'off', 'bookings' => 'plan', 'neobstojeci' => 'on'],
        ])->assertSessionHasNoErrors();

        $company->refresh();
        $this->assertSame(['billing' => false, 'website' => true], $company->moduleOverrides()->orderBy('module')->pluck('enabled', 'module')->all());
        $this->assertTrue($owner->refresh()->can('website.edit'));
        $this->assertFalse($owner->can('billing.view'));

        // Nazaj na paket
        $this->actingAs($this->admin)->put(route('platform.companies.modules.update', $company), [
            'modules' => ['website' => 'plan', 'billing' => 'plan'],
        ]);
        $this->assertSame(0, $company->moduleOverrides()->count());

        $this->actingAs($this->admin)->put(route('platform.companies.modules.update', $company), [
            'modules' => ['website' => 'mogoce'],
        ])->assertSessionHasErrors('modules.website');
    }

    public function test_superadmin_role_is_granted_to_others_but_not_changed_on_self(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->patch(route('platform.users.update', $user), ['is_superadmin' => true])->assertSessionHasNoErrors();
        $this->assertTrue($user->refresh()->is_superadmin);

        $this->actingAs($this->admin)->patch(route('platform.users.update', $this->admin), ['is_superadmin' => false])
            ->assertSessionHasErrors('is_superadmin');
        $this->assertTrue($this->admin->refresh()->is_superadmin);
    }

    public function test_superadmin_enters_a_company_and_manages_it(): void
    {
        $company = $this->createCompany();
        $staff = $this->memberOf($company, RoleTemplates::STAFF);

        $this->actingAs($this->admin)->post(route('companies.switch', $company))->assertRedirect(route('dashboard'));
        $this->actingAs($this->admin)->get(route('company.members.index'))->assertOk();
        $this->actingAs($this->admin)
            ->patch(route('company.members.update', $staff->id), ['is_active' => false])
            ->assertSessionHasNoErrors();
    }
}

<?php

namespace Tests\Feature\Platform;

use App\Authorization\RoleTemplates;
use App\Models\Plan;
use App\Models\User;
use App\Support\BookingPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Paketi: urejanje v Platformi, moduli paketa, omejitve in javni cenik.
 */
class PlanAdministrationTest extends TestCase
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
    private function planData(array $overrides = []): array
    {
        return [
            'key' => 'premium',
            'name' => 'Premium',
            'description' => 'Za največje.',
            'price_monthly' => '59.90',
            'price_yearly' => '599',
            'features' => ['Vse iz paketa Poslovni', '  Osebni svetovalec  '],
            'modules' => ['website', 'bookings'],
            'max_members' => null,
            'max_offers' => 50,
            'is_active' => true,
            'is_public' => true,
            'is_featured' => false,
            'sort_order' => 40,
            ...$overrides,
        ];
    }

    public function test_migration_keeps_existing_plans_and_their_modules(): void
    {
        $this->assertSame(['basic', 'pro', 'business'], Plan::query()->ordered()->pluck('key')->all());
        $this->assertNotContains('website', Plan::byKey('basic')->modules);
        $this->assertContains('website', Plan::byKey('pro')->modules);
    }

    public function test_superadmin_creates_a_plan_with_prices_in_cents(): void
    {
        $this->actingAs($this->admin)->post(route('platform.plans.store'), $this->planData())
            ->assertRedirect();

        $plan = Plan::byKey('premium');
        $this->assertSame(5990, $plan->price_monthly);
        $this->assertSame(59900, $plan->price_yearly);
        $this->assertSame(['Vse iz paketa Poslovni', 'Osebni svetovalec'], $plan->features);
        // Moduli so v vrstnem redu registra
        $this->assertSame(['bookings', 'website'], $plan->modules);
        $this->assertNull($plan->max_members);
        $this->assertSame(50, $plan->max_offers);
    }

    public function test_plan_key_is_unique_and_cannot_change(): void
    {
        $this->actingAs($this->admin)->post(route('platform.plans.store'), $this->planData(['modules' => ['neobstojeci']]))
            ->assertSessionHasErrors('modules.0');
        $this->actingAs($this->admin)->post(route('platform.plans.store'), $this->planData(['key' => 'pro']))
            ->assertSessionHasErrors('key');
        $this->actingAs($this->admin)->post(route('platform.plans.store'), $this->planData(['key' => 'Velik Paket']))
            ->assertSessionHasErrors('key');

        $pro = Plan::byKey('pro');
        $this->actingAs($this->admin)->put(route('platform.plans.update', $pro), $this->planData(['key' => 'drug']))
            ->assertSessionHasErrors('key');

        $data = $this->planData(['name' => 'Pro+', 'price_monthly' => '29,90']);
        unset($data['key']);
        $this->actingAs($this->admin)->put(route('platform.plans.update', $pro), $data)
            ->assertSessionHasErrors('price_monthly');

        $data['price_monthly'] = '29.90';
        $this->actingAs($this->admin)->put(route('platform.plans.update', $pro), $data)->assertSessionHasNoErrors();
        $this->assertSame('pro', $pro->refresh()->key);
        $this->assertSame('Pro+', $pro->name);
        $this->assertSame(2990, $pro->price_monthly);
    }

    public function test_plan_modules_decide_what_companies_can_use(): void
    {
        $company = $this->createCompany('business');
        $this->assertTrue($company->hasModule('website'));

        $plan = Plan::byKey('business');
        $plan->update(['modules' => array_values(array_diff($plan->modules, ['website']))]);

        $this->assertFalse($company->fresh()?->hasModule('website'));
    }

    public function test_plan_in_use_cannot_be_deleted(): void
    {
        $this->createCompany('basic');

        $this->actingAs($this->admin)->delete(route('platform.plans.destroy', Plan::byKey('basic')))->assertRedirect();
        $this->assertNotNull(Plan::query()->where('key', 'basic')->first());

        $this->actingAs($this->admin)->delete(route('platform.plans.destroy', Plan::byKey('pro')))
            ->assertRedirect(route('platform.plans.index'));
        $this->assertNull(Plan::query()->where('key', 'pro')->first());
    }

    public function test_inactive_plan_cannot_be_given_to_a_new_company(): void
    {
        Plan::byKey('pro')->update(['is_active' => false]);

        $this->actingAs($this->admin)->post(route('platform.companies.store'), [
            'name' => 'Novo', 'slug' => 'novo', 'plan' => 'pro', 'owner_email' => 'lastnik@example.com',
        ])->assertSessionHasErrors('plan');
    }

    public function test_member_limit_counts_members_and_open_invitations(): void
    {
        Plan::byKey('basic')->update(['max_members' => 2]);
        $company = $this->createCompany('basic');
        $owner = $this->ownerOf($company);
        $staffRole = $company->roles()->where('name', RoleTemplates::STAFF)->value('id');

        $this->actingAs($owner)->post(route('company.invitations.store'), ['email' => 'a@example.com', 'role_id' => $staffRole])
            ->assertSessionHasNoErrors();
        $this->actingAs($owner)->post(route('company.invitations.store'), ['email' => 'b@example.com', 'role_id' => $staffRole])
            ->assertSessionHasErrors('email');
    }

    public function test_offer_limit_blocks_new_offers(): void
    {
        Plan::byKey('basic')->update(['max_offers' => 1]);
        $company = $this->createCompany('basic');
        BookingPresets::apply($company, 'riding');

        $this->actingAs($this->ownerOf($company))->post(route('company.resource-types.store'), [
            'name' => 'Druga ponudba', 'booking_mode' => 'hourly',
        ])->assertSessionHasErrors('name');
    }

    public function test_home_page_shows_only_active_public_plans(): void
    {
        Plan::byKey('basic')->update(['is_public' => true, 'price_monthly' => 990, 'features' => ['Rezervacije']]);
        Plan::byKey('pro')->update(['is_public' => true, 'is_active' => false]);

        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('plans', 1)
                ->where('plans.0.key', 'basic')
                ->where('plans.0.price_monthly', 990)
                ->where('plans.0.features', ['Rezervacije']));
    }

    public function test_superadmin_sees_plan_pages(): void
    {
        $this->createCompany('pro');

        $this->actingAs($this->admin)->get(route('platform.plans.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('platform/plans/index')
                ->has('plans', 3)
                ->where('plans.1.key', 'pro')
                ->where('plans.1.companies_count', 1));

        $this->actingAs($this->admin)->get(route('platform.plans.edit', Plan::byKey('pro')))
            ->assertInertia(fn (Assert $page) => $page
                ->component('platform/plans/edit')
                ->where('plan.key', 'pro')
                ->where('plan.companies_count', 1)
                ->has('modules'));

        $this->actingAs($this->admin)->get(route('platform.plans.create'))
            ->assertInertia(fn (Assert $page) => $page->component('platform/plans/edit')->where('plan', null));
    }

    public function test_only_superadmin_manages_plans(): void
    {
        $owner = $this->ownerOf($this->createCompany());

        $this->actingAs($owner)->get(route('platform.plans.index'))->assertForbidden();
        $this->actingAs($owner)->post(route('platform.plans.store'), $this->planData())->assertForbidden();
    }
}

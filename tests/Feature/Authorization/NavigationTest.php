<?php

namespace Tests\Feature\Authorization;

use App\Authorization\NavigationBuilder;
use App\Authorization\RoleTemplates;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Poti modulov še ne obstajajo; za test jih ustvarimo
        Route::get('/company/bookings', fn () => '')->name('company.bookings.index');
        Route::get('/company/billing', fn () => '')->name('company.billing.index');
        Route::get('/platform/companies', fn () => '')->name('platform.companies.index');
        Route::getRoutes()->refreshNameLookups();
    }

    /**
     * @return list<string>
     */
    private function titles(User $user, string $group = 'main'): array
    {
        $groups = collect(app(NavigationBuilder::class)->forUser($user))->keyBy('key');

        return array_column($groups[$group]['items'] ?? [], 'title');
    }

    public function test_menu_shows_modules_the_user_can_view_and_skips_missing_routes(): void
    {
        $company = $this->createCompany();

        $this->assertSame(['Nadzorna plošča', 'Rezervacije', 'Ponudba', 'Zaposleni', 'Vloge in pravice', 'Dnevnik sprememb', 'Paket in plačila'], $this->titles($this->ownerOf($company)));
        $this->assertSame(['Nadzorna plošča', 'Rezervacije', 'Ponudba'], $this->titles($this->memberOf($company, RoleTemplates::STAFF)));
    }

    public function test_disabled_module_disappears_from_the_menu(): void
    {
        $company = $this->createCompany();
        $company->setModule('billing', false);

        $this->assertNotContains('Paket in plačila', $this->titles($this->ownerOf($company)));
    }

    public function test_platform_menu_is_only_for_superadmin(): void
    {
        $company = $this->createCompany();

        $this->assertSame(['Podjetja', 'Uporabniki', 'Moduli in paketi', 'Dnevnik sprememb'], $this->titles(User::factory()->superadmin()->create(), 'platform'));
        $this->assertSame([], $this->titles($this->ownerOf($company), 'platform'));
    }
}

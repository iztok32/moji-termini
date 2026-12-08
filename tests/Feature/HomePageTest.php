<?php

namespace Tests\Feature;

use App\Support\BookingPresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Domača stran platforme prikaže samo aktivna podjetja z aktivno ponudbo.
 */
class HomePageTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    public function test_lists_active_companies_with_active_offers(): void
    {
        $visible = $this->createCompany(name: 'Konjeniški klub');
        BookingPresets::apply($visible, 'riding');

        $inactive = $this->createCompany(name: 'Zaprto podjetje');
        BookingPresets::apply($inactive, 'riding');
        $inactive->update(['is_active' => false]);

        // Podjetje brez ponudbe se ne prikaže
        $this->createCompany(name: 'Prazno podjetje');

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->has('companies', 1)
                ->where('companies.0.name', 'Konjeniški klub')
                ->where('companies.0.slug', $visible->slug)
                ->has('companies.0.types', 1)
            );
    }

    public function test_hides_inactive_offers(): void
    {
        $company = $this->createCompany();
        BookingPresets::apply($company, 'riding')->update(['is_active' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('companies', 0));
    }
}

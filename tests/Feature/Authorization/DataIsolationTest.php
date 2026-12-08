<?php

namespace Tests\Feature\Authorization;

use App\Authorization\RoleTemplates;
use App\Enums\RoleType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

class DataIsolationTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    public function test_company_data_is_limited_to_the_active_company(): void
    {
        $company = $this->createCompany();
        $other = $this->createCompany();
        $this->actingAs($this->memberOf($company, RoleTemplates::STAFF));

        $this->assertSame([$company->id], Role::query()->distinct()->pluck('company_id')->all());
        $this->assertNull(Role::find($other->roles()->value('id')));
    }

    public function test_user_without_active_company_sees_no_company_data(): void
    {
        $this->createCompany();
        $this->actingAs(User::factory()->create());

        $this->assertSame(0, Role::count());
    }

    public function test_new_records_get_the_active_company(): void
    {
        $company = $this->createCompany();
        $this->actingAs($this->memberOf($company, RoleTemplates::STAFF));

        $role = Role::create(['name' => 'Receptor', 'type' => RoleType::Custom]);

        $this->assertSame($company->id, $role->company_id);
    }
}

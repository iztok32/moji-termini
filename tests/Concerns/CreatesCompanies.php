<?php

namespace Tests\Concerns;

use App\Actions\Companies\AddMember;
use App\Actions\Companies\CreateCompany;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesCompanies
{
    protected function createCompany(string $plan = 'business', ?User $owner = null, ?string $name = null): Company
    {
        $name ??= 'Podjetje '.Str::random(6);

        return app(CreateCompany::class)->handle($name, Str::slug($name), Plan::byKey($plan), $owner ?? User::factory()->create());
    }

    /**
     * Nov uporabnik, član podjetja z dano vlogo.
     */
    protected function memberOf(Company $company, string $roleName): User
    {
        $user = User::factory()->create();
        app(AddMember::class)->handle($company, $user, $roleName);

        return $user->refresh();
    }

    protected function ownerOf(Company $company): User
    {
        /** @var User */
        return $company->members()->wherePivot('role_id', $company->roles()->where('type', 'owner')->value('id'))->firstOrFail();
    }
}

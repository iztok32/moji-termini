<?php

namespace App\Actions\Companies;

use App\Authorization\CompanyContextResolver;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use InvalidArgumentException;

/**
 * Doda uporabnika v podjetje z dano vlogo (brez preverjanja, kdo to počne –
 * pravila upravljanja članov so v 2. fazi v MemberManager).
 */
final class AddMember
{
    public function __construct(private CompanyContextResolver $contexts) {}

    public function handle(Company $company, User $user, Role|string $role): void
    {
        $role = is_string($role)
            ? $company->roles()->where('name', $role)->firstOrFail()
            : $role;

        if ($role->company_id !== $company->id) {
            throw new InvalidArgumentException(__('Vloga ne pripada podjetju.'));
        }

        $company->members()->syncWithoutDetaching([
            $user->id => ['role_id' => $role->id, 'is_active' => true, 'joined_at' => now()],
        ]);

        if ($user->current_company_id === null) {
            $user->forceFill(['current_company_id' => $company->id])->saveQuietly();
        }

        $this->contexts->forget($user);
    }
}

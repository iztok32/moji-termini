<?php

namespace App\Authorization;

use App\Models\Company;
use App\Models\Membership;
use App\Models\Role;
use App\Models\User;

/**
 * Aktivno podjetje enega uporabnika: članstvo, vloga in pravice.
 * Razreši se enkrat na zahtevo (glej CompanyContextResolver).
 */
final class CompanyContext
{
    /** @var list<string>|null */
    private ?array $permissions = null;

    public function __construct(
        public readonly User $user,
        public readonly ?Company $company,
        public readonly ?Membership $membership,
    ) {}

    public function role(): ?Role
    {
        return $this->membership?->role;
    }

    /**
     * Pravice uporabnika v aktivnem podjetju, omejene na module, ki jih podjetje ima.
     * Lastnik in superadmin imata vse pravice teh modulov.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        if ($this->permissions !== null) {
            return $this->permissions;
        }

        if ($this->company === null) {
            return $this->permissions = [];
        }

        $available = ModuleRegistry::permissionsForModules($this->company->enabledModules());

        if ($this->user->is_superadmin) {
            return $this->permissions = $available;
        }

        $role = $this->role();

        if ($role === null) {
            return $this->permissions = [];
        }

        if ($role->isOwner()) {
            return $this->permissions = $available;
        }

        return $this->permissions = array_values(array_intersect($available, $role->storedPermissions()));
    }

    public function allows(string $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}

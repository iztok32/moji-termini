<?php

namespace App\Services;

use App\Authorization\CompanyContext;
use App\Authorization\ModuleRegistry;
use App\Enums\RoleType;
use App\Models\Company;
use App\Models\Membership;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pravila upravljanja vlog (docs/zasnova/vloge-in-pravice.md, pogl. 6).
 * Kontrolerji preverijo roles.manage, tukaj so pravila glede na to, kdo ureja kaj.
 */
final class RoleManager
{
    /**
     * Dejanske pravice vloge v podjetju (lastnik: vse pravice modulov podjetja).
     *
     * @return list<string>
     */
    public static function effectivePermissions(Role $role, Company $company): array
    {
        $available = ModuleRegistry::permissionsForModules($company->enabledModules());

        return $role->isOwner()
            ? $available
            : array_values(array_intersect($available, $role->storedPermissions()));
    }

    public static function actsAsOwner(CompanyContext $actor): bool
    {
        return $actor->user->is_superadmin || $actor->role()?->isOwner() === true;
    }

    /**
     * Ali lahko akter ureja to vlogo: ne lastnikove, ne svoje (razen superadmin).
     */
    public function canEdit(CompanyContext $actor, Role $role): bool
    {
        if ($role->isOwner()) {
            return false;
        }

        return $actor->user->is_superadmin || $actor->role()?->id !== $role->id;
    }

    public function canDelete(CompanyContext $actor, Role $role): bool
    {
        return $role->type === RoleType::Custom && $this->canEdit($actor, $role);
    }

    /**
     * @param  list<string>  $permissions
     */
    public function create(CompanyContext $actor, string $name, ?string $description, array $permissions): Role
    {
        $company = $this->company($actor);
        $this->ensureUniqueName($company, $name);
        $this->ensureCanChange($actor, [], $permissions);

        return DB::transaction(function () use ($company, $name, $description, $permissions) {
            $role = $company->roles()->create([
                'name' => $name,
                'type' => RoleType::Custom,
                'description' => $description,
                'sort_order' => (int) $company->roles()->max('sort_order') + 1,
            ]);

            $role->syncPermissions($permissions);

            Audit::record('role.created', $company, __('Ustvarjena vloga :name.', ['name' => $name]), $role, [
                'permissions' => ['added' => $permissions, 'removed' => []],
            ]);

            return $role;
        });
    }

    /**
     * Akter lahko spreminja samo pravice, ki jih ima sam; ostale pravice vloge ostanejo nespremenjene.
     *
     * @param  list<string>  $permissions
     */
    public function update(CompanyContext $actor, Role $role, string $name, ?string $description, array $permissions): void
    {
        $company = $this->company($actor);
        $this->ensureEditable($actor, $role);
        $this->ensureUniqueName($company, $name, $role->id);
        $current = $role->storedPermissions();
        $this->ensureCanChange($actor, $current, $permissions);

        $changes = Audit::diff(
            ['name' => $role->name, 'description' => $role->description],
            ['name' => $name, 'description' => $description],
        );
        $added = array_values(array_diff($permissions, $current));
        $removed = array_values(array_diff($current, $permissions));

        if ($added !== [] || $removed !== []) {
            $changes['permissions'] = ['added' => $added, 'removed' => $removed];
        }

        if ($changes === []) {
            return;
        }

        DB::transaction(function () use ($company, $role, $name, $description, $permissions, $changes) {
            $oldName = $role->name;
            $role->update(['name' => $name, 'description' => $description]);
            $role->syncPermissions($permissions);

            Audit::record('role.updated', $company, __('Spremenjena vloga :name.', ['name' => $oldName]), $role, $changes);
        });
    }

    public function delete(CompanyContext $actor, Role $role): void
    {
        if (! $this->canDelete($actor, $role)) {
            throw ValidationException::withMessages(['role' => __('Lastnikove, sistemske in svoje vloge ni mogoče izbrisati.')]);
        }

        if (Membership::query()->where('role_id', $role->id)->exists()) {
            throw ValidationException::withMessages(['role' => __('Vlogo imajo zaposleni; najprej jim dodelite drugo vlogo.')]);
        }

        $permissions = $role->storedPermissions();
        $role->delete();

        Audit::record('role.deleted', $this->company($actor), __('Izbrisana vloga :role.', ['role' => $role->name]), $role, [
            'permissions' => ['added' => [], 'removed' => $permissions],
        ]);
    }

    private function ensureEditable(CompanyContext $actor, Role $role): void
    {
        if (! $this->canEdit($actor, $role)) {
            throw ValidationException::withMessages(['role' => $role->isOwner()
                ? __('Vloge lastnika ni mogoče urejati.')
                : __('Svoje vloge ne morete urejati.')]);
        }
    }

    private function ensureUniqueName(Company $company, string $name, ?int $ignoreId = null): void
    {
        $taken = $company->roles()
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['name' => __('Vloga s tem imenom že obstaja.')]);
        }
    }

    /**
     * Dodane in odvzete pravice morajo biti med akterjevimi pravicami.
     *
     * @param  list<string>  $current
     * @param  list<string>  $requested
     */
    private function ensureCanChange(CompanyContext $actor, array $current, array $requested): void
    {
        foreach ($requested as $permission) {
            if (! ModuleRegistry::exists($permission)) {
                throw ValidationException::withMessages(['permissions' => __('Neznana pravica: :permission', ['permission' => $permission])]);
            }
        }

        $changed = array_merge(array_diff($requested, $current), array_diff($current, $requested));
        $forbidden = array_values(array_diff($changed, $actor->permissions()));

        if ($forbidden !== []) {
            throw ValidationException::withMessages([
                'permissions' => __('Spreminjate lahko samo pravice, ki jih imate sami: :permissions', ['permissions' => implode(', ', $forbidden)]),
            ]);
        }
    }

    private function company(CompanyContext $actor): Company
    {
        return $actor->company ?? throw new \LogicException(__('Ni aktivnega podjetja.'));
    }
}

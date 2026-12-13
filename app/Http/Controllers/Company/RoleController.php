<?php

namespace App\Http\Controllers\Company;

use App\Authorization\ModuleRegistry;
use App\Authorization\NavigationBuilder;
use App\Models\Membership;
use App\Models\Role;
use App\Services\RoleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function __construct(private RoleManager $roles) {}

    public function index(Request $request): Response
    {
        $actor = $this->actor($request);
        $company = $this->company($request);
        $canManage = $request->user()?->can('roles.manage') === true;

        $roles = $company->roles()->get();
        $memberCounts = Membership::query()
            ->where('company_id', $company->id)
            ->selectRaw('role_id, count(*) as aggregate')
            ->groupBy('role_id')
            ->pluck('aggregate', 'role_id');

        $selected = $roles->firstWhere('id', (int) $request->query('role')) ?? $roles->first();
        $enabledModules = $company->enabledModules();

        return Inertia::render('company/roles/index', [
            'roles' => $roles->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'type' => $role->type->value,
                'description' => $role->description,
                'members_count' => (int) ($memberCounts[$role->id] ?? 0),
            ])->values(),
            'selected' => $selected ? [
                'id' => $selected->id,
                'name' => $selected->name,
                'type' => $selected->type->value,
                'description' => $selected->description,
                // Lastnik: izračunane pravice; ostali: shranjene (tudi moduli izven paketa, da se ohranijo)
                'permissions' => $selected->isOwner()
                    ? RoleManager::effectivePermissions($selected, $company)
                    : $selected->storedPermissions(),
                'can_edit' => $canManage && $this->roles->canEdit($actor, $selected),
                'can_delete' => $canManage && $this->roles->canDelete($actor, $selected),
                'menu_preview' => app(NavigationBuilder::class)->companyItems(RoleManager::effectivePermissions($selected, $company)),
            ] : null,
            'modules' => collect(ModuleRegistry::modules())->map(fn (array $module, string $key) => [
                'key' => $key,
                'label' => __($module['label']),
                'in_plan' => in_array($key, $enabledModules, true),
                'actions' => array_map(fn (string $action) => [
                    'permission' => "{$key}.{$action}",
                    'label' => ModuleRegistry::actionLabel($action),
                ], $module['actions']),
            ])->values(),
            // Pravice, ki jih akter lahko dodeli ali odvzame
            'grantable' => $actor->permissions(),
            'can_manage' => $canManage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $role = $this->roles->create($this->actor($request), $data['name'], $data['description'], $data['permissions']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vloga je ustvarjena.')]);

        return to_route('company.roles.index', ['role' => $role->id]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $this->validated($request);

        $this->roles->update($this->actor($request), $role, $data['name'], $data['description'], $data['permissions']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vloga je shranjena.')]);

        return to_route('company.roles.index', ['role' => $role->id]);
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->roles->delete($this->actor($request), $role);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vloga je izbrisana.')]);

        return to_route('company.roles.index');
    }

    /**
     * @return array{name: string, description: string|null, permissions: list<string>}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::in(ModuleRegistry::permissions())],
        ]);

        return [
            'name' => trim((string) $data['name']),
            'description' => isset($data['description']) ? (string) $data['description'] : null,
            'permissions' => array_values(array_unique(array_map('strval', (array) $data['permissions']))),
        ];
    }
}

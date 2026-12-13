<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Companies\CreateCompany;
use App\Authorization\ModuleRegistry;
use App\Enums\RoleType;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use App\Rules\CompanySlug;
use App\Services\Audit;
use App\Services\MemberManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Podjetja na platformi (samo superadmin).
 */
class CompanyController extends Controller
{
    /** Stolpci, po katerih se seznam lahko razvrsti (parameter sort). */
    private const SORTS = ['name', 'plan', 'members', 'offers', 'bookings', 'created'];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'plan' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'owner' => ['nullable', Rule::in(['with', 'without'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $search = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        $sort = $filters['sort'] ?? 'name';
        $dir = $filters['dir'] ?? ($sort === 'name' || $sort === 'plan' ? 'asc' : 'desc');

        // aktiven član z vlogo lastnika
        $hasOwner = fn ($q) => $q->where('company_user.is_active', true)
            ->whereIn('company_user.role_id', Role::withoutGlobalScopes()->where('type', RoleType::Owner->value)->select('id'));

        $companies = Company::query()
            ->select('companies.*')
            // iskanje po imenu, naslovu ter imenu ali e-naslovu člana
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->whereRaw('lower(companies.name) like ?', ['%'.$search.'%'])
                ->orWhere('companies.slug', 'like', '%'.$search.'%')
                ->orWhereHas('members', fn ($m) => $m
                    ->whereRaw('lower(users.name) like ?', ['%'.$search.'%'])
                    ->orWhereRaw('lower(users.email) like ?', ['%'.$search.'%']))))
            ->when($filters['plan'] ?? null, fn ($q, $plan) => $q->whereHas('plan', fn ($p) => $p->where('key', $plan)))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('companies.is_active', $status === 'active'))
            ->when(($filters['owner'] ?? null) === 'with', fn ($q) => $q->whereHas('members', $hasOwner))
            ->when(($filters['owner'] ?? null) === 'without', fn ($q) => $q->whereDoesntHave('members', $hasOwner))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('companies.created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('companies.created_at', '<=', $to))
            ->withCount([
                'members as active_members_count' => fn ($q) => $q->where('company_user.is_active', true),
                'resourceTypes as offers_count',
                'bookings',
            ])
            ->when($sort === 'plan', fn ($q) => $q
                ->join('plans', 'plans.id', '=', 'companies.plan_id')
                ->orderBy('plans.sort_order', $dir))
            ->when($sort !== 'plan', fn ($q) => $q->orderBy(match ($sort) {
                'members' => 'active_members_count',
                'offers' => 'offers_count',
                'bookings' => 'bookings_count',
                'created' => 'companies.created_at',
                default => 'companies.name',
            }, $dir))
            ->orderBy('companies.name')
            ->paginate(25)
            ->withQueryString();

        $owners = $this->ownerNames(array_values(array_map(fn (Company $c) => $c->id, $companies->items())));

        return Inertia::render('platform/companies/index', [
            'companies' => $companies->through(fn (Company $company) => [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
                'plan' => $company->plan->key,
                'is_active' => $company->is_active,
                'members_count' => (int) $company->getAttribute('active_members_count'),
                'offers_count' => (int) $company->getAttribute('offers_count'),
                'bookings_count' => (int) $company->getAttribute('bookings_count'),
                'owners' => $owners[$company->id] ?? [],
                'created_at' => $company->created_at?->format('Y-m-d'),
            ]),
            'filters' => [
                'q' => trim((string) ($filters['q'] ?? '')),
                'plan' => $filters['plan'] ?? '',
                'status' => $filters['status'] ?? '',
                'owner' => $filters['owner'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
                'sort' => $sort,
                'dir' => $dir,
            ],
            'plans' => self::plans(),
        ]);
    }

    /**
     * Novo podjetje: obstoječi uporabnik postane lastnik, sicer lastnik dobi vabilo.
     */
    public function store(Request $request, CreateCompany $createCompany, MemberManager $members): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', new CompanySlug, Rule::unique('companies', 'slug')],
            'plan' => ['required', 'string', Rule::exists('plans', 'key')->where('is_active', true)],
            'owner_email' => ['required', 'string', 'email', 'max:255'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $email = mb_strtolower(trim((string) $data['owner_email']));
        $owner = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        $company = DB::transaction(function () use ($data, $owner, $email, $createCompany, $members, $admin) {
            $company = $createCompany->handle(
                trim((string) $data['name']),
                (string) $data['slug'],
                Plan::byKey((string) $data['plan']),
                $owner,
            );

            Audit::record('company.created', $company,
                __('Ustvarjeno podjetje :company (paket :plan), lastnik :owner.', [
                    'company' => $company->name,
                    'plan' => $company->plan->name,
                    'owner' => $owner ? "{$owner->name} ({$owner->email})" : __(':email (vabilo)', ['email' => $email]),
                ]),
                $company);

            if ($owner === null) {
                $members->inviteToCompany($company, $email, $company->roles()->where('type', RoleType::Owner->value)->firstOrFail(), $admin);
            }

            return $company;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $owner
            ? __('Podjetje je ustvarjeno, lastnik je :owner.', ['owner' => $owner->name])
            : __('Podjetje je ustvarjeno, lastniku smo poslali vabilo na :email.', ['email' => $email])]);

        return to_route('platform.companies.edit', $company);
    }

    public function edit(Company $company): Response
    {
        $memberships = Membership::query()
            ->where('company_id', $company->id)
            ->with(['user', 'role'])
            ->get()
            ->sortBy(fn (Membership $m) => [$m->role->sort_order, mb_strtolower($m->user->name)])
            ->values();

        $planModules = ModuleRegistry::modulesForPlan($company->plan);
        $overrides = $company->moduleOverrides->pluck('enabled', 'module');

        return Inertia::render('platform/companies/edit', [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
                'plan' => $company->plan->key,
                'is_active' => $company->is_active,
                'created_at' => $company->created_at?->format('Y-m-d'),
            ],
            'modules' => collect(ModuleRegistry::modules())->map(fn (array $module, string $key) => [
                'key' => $key,
                'label' => __($module['label']),
                'in_plan' => in_array($key, $planModules, true),
                // 'plan' = velja paket, 'on'/'off' = izjema
                'setting' => $overrides->has($key) ? ($overrides[$key] ? 'on' : 'off') : 'plan',
                'enabled' => $company->hasModule($key),
            ])->values(),
            'members' => $memberships->map(fn (Membership $m) => [
                'user_id' => $m->user_id,
                'name' => $m->user->name,
                'email' => $m->user->email,
                'role' => $m->role->name,
                'role_id' => $m->role_id,
                'is_owner' => $m->role->isOwner(),
                'is_superadmin' => $m->user->is_superadmin,
                'is_active' => $m->is_active,
                'joined_at' => $m->joined_at?->format('Y-m-d'),
            ]),
            // Superadmin sme dodeliti vsako vlogo podjetja
            'roles' => $company->roles->map(fn (Role $role) => ['id' => $role->id, 'name' => $role->name])->values(),
            'invitations' => Invitation::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->pending()
                ->with('role')
                ->orderBy('email')
                ->get()
                ->map(fn (Invitation $i) => [
                    'id' => $i->id,
                    'email' => $i->email,
                    'role' => $i->role->name,
                    'expires_at' => $i->expires_at->format('Y-m-d'),
                    'is_expired' => $i->isExpired(),
                ]),
            'plans' => self::plans(),
        ]);
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', new CompanySlug, Rule::unique('companies', 'slug')->ignore($company->id)],
            'plan' => ['required', 'string', Rule::exists('plans', 'key')],
            'is_active' => ['required', 'boolean'],
        ]);

        $before = self::auditAttributes($company);

        $company->update([
            'name' => trim((string) $data['name']),
            'slug' => (string) $data['slug'],
            'plan_id' => Plan::byKey((string) $data['plan'])->id,
            'is_active' => (bool) $data['is_active'],
        ]);
        $company->load('plan');

        $changes = Audit::diff($before, self::auditAttributes($company));

        if ($changes !== []) {
            Audit::record('company.updated', $company, __('Spremenjeni podatki podjetja :company.', ['company' => $company->name]), $company, $changes);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Podjetje je shranjeno.')]);

        return back();
    }

    /**
     * Izjeme od paketa: za vsak modul 'plan' (velja paket), 'on' ali 'off'.
     */
    public function updateModules(Request $request, Company $company): RedirectResponse
    {
        $keys = array_keys(ModuleRegistry::modules());

        $data = $request->validate([
            'modules' => ['required', 'array'],
            'modules.*' => ['required', Rule::in(['plan', 'on', 'off'])],
        ]);

        /** @var array<string, string> $settings */
        $settings = $data['modules'];

        $settingOf = fn () => collect($keys)->mapWithKeys(fn (string $key) => [
            $key => match ($company->moduleOverrides->firstWhere('module', $key)?->enabled) {
                true => 'on',
                false => 'off',
                null => 'plan',
            },
        ])->all();
        $before = $settingOf();

        DB::transaction(function () use ($company, $settings, $keys, $settingOf, $before) {
            foreach ($settings as $module => $setting) {
                if (in_array($module, $keys, true)) {
                    $company->setModule($module, match ($setting) {
                        'on' => true,
                        'off' => false,
                        default => null,
                    });
                }
            }

            $company->load('moduleOverrides');
            $changes = Audit::diff($before, $settingOf());

            if ($changes !== []) {
                Audit::record('company.modules_updated', $company, __('Spremenjeni moduli podjetja :company.', ['company' => $company->name]), $company, $changes);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Moduli so shranjeni.')]);

        return back();
    }

    /**
     * Imena aktivnih lastnikov po podjetjih.
     *
     * @param  list<int>  $companyIds
     * @return array<int, list<string>>
     */
    private function ownerNames(array $companyIds): array
    {
        $owners = [];

        Membership::query()
            ->whereIn('company_user.company_id', $companyIds)
            ->where('company_user.is_active', true)
            ->join('roles', 'roles.id', '=', 'company_user.role_id')
            ->join('users', 'users.id', '=', 'company_user.user_id')
            ->where('roles.type', RoleType::Owner->value)
            ->orderBy('users.name')
            ->get(['company_user.company_id', 'users.name'])
            ->each(function (Membership $row) use (&$owners) {
                $owners[$row->company_id][] = (string) $row->getAttribute('name');
            });

        return $owners;
    }

    /**
     * Atributi podjetja, katerih spremembe se beležijo.
     *
     * @return array<string, mixed>
     */
    private static function auditAttributes(Company $company): array
    {
        return [
            'name' => $company->name,
            'slug' => $company->slug,
            'plan' => $company->plan->key,
            'is_active' => $company->is_active,
        ];
    }

    /**
     * Paketi za izbiro pri podjetju; neaktivni so označeni (podjetje ga lahko še ima).
     *
     * @return list<array{value: string, label: string}>
     */
    public static function plans(): array
    {
        return array_values(Plan::query()->ordered()->get()
            ->map(fn (Plan $plan) => [
                'value' => $plan->key,
                'label' => $plan->is_active ? $plan->name : __(':plan (neaktiven)', ['plan' => $plan->name]),
            ])
            ->all());
    }
}

<?php

namespace App\Http\Controllers\Platform;

use App\Enums\RoleType;
use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Models\Company;
use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Vsi uporabniki platforme (samo superadmin).
 */
class UserController extends Controller
{
    /** Stolpci, po katerih se seznam lahko razvrsti (parameter sort). */
    private const SORTS = ['name', 'companies', 'bookings', 'created'];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'company' => ['nullable', 'integer'],
            'membership' => ['nullable', Rule::in(['owner', 'staff', 'any', 'none'])],
            'superadmin' => ['nullable', Rule::in(['yes', 'no'])],
            'verified' => ['nullable', Rule::in(['yes', 'no'])],
            'locale' => ['nullable', Rule::in(SetLocale::locales())],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $search = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        $sort = $filters['sort'] ?? 'name';
        $dir = $filters['dir'] ?? ($sort === 'name' ? 'asc' : 'desc');
        $companyId = isset($filters['company']) ? (int) $filters['company'] : null;

        // Članstvo (po želji v izbranem podjetju): lastnik, druga vloga ali katerokoli
        $ownerRoles = Role::withoutGlobalScopes()->where('type', RoleType::Owner->value)->select('id');
        $membership = fn (?string $kind) => fn ($q) => $q
            ->when($companyId, fn ($q) => $q->where('company_user.company_id', $companyId))
            ->when($kind === 'owner', fn ($q) => $q->whereIn('company_user.role_id', $ownerRoles))
            ->when($kind === 'staff', fn ($q) => $q->whereNotIn('company_user.role_id', $ownerRoles));

        $kind = $filters['membership'] ?? null;

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->whereRaw('lower(name) like ?', ['%'.$search.'%'])
                ->orWhereRaw('lower(email) like ?', ['%'.$search.'%'])))
            ->when($kind === 'none', fn ($q) => $q->whereDoesntHave('companies', $membership(null)))
            ->when($kind !== 'none' && ($kind !== null || $companyId), fn ($q) => $q->whereHas('companies', $membership($kind)))
            ->when($filters['superadmin'] ?? null, fn ($q, $v) => $q->where('is_superadmin', $v === 'yes'))
            ->when(($filters['verified'] ?? null) === 'yes', fn ($q) => $q->whereNotNull('email_verified_at'))
            ->when(($filters['verified'] ?? null) === 'no', fn ($q) => $q->whereNull('email_verified_at'))
            ->when($filters['locale'] ?? null, fn ($q, $locale) => $locale === config('app.locale')
                ? $q->where(fn ($q) => $q->where('locale', $locale)->orWhereNull('locale'))
                : $q->where('locale', $locale))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->withCount(['companies', 'bookings'])
            ->orderBy(match ($sort) {
                'companies' => 'companies_count',
                'bookings' => 'bookings_count',
                'created' => 'created_at',
                default => 'name',
            }, $dir)
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $memberships = Membership::query()
            ->whereIn('user_id', array_map(fn (User $u) => $u->id, $users->items()))
            ->with(['company', 'role'])
            ->get()
            ->groupBy('user_id');

        /** @var User $admin */
        $admin = $request->user();

        return Inertia::render('platform/users/index', [
            'users' => $users->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified' => $user->email_verified_at !== null,
                'is_superadmin' => $user->is_superadmin,
                'is_self' => $user->id === $admin->id,
                'created_at' => $user->created_at?->format('Y-m-d'),
                'locale' => $user->locale,
                'bookings_count' => (int) $user->getAttribute('bookings_count'),
                'memberships' => ($memberships[$user->id] ?? collect())->map(fn (Membership $m) => [
                    'company_id' => $m->company_id,
                    'company' => $m->company->name,
                    'role' => $m->role->name,
                    'is_active' => $m->is_active && $m->company->is_active,
                ])->values(),
            ]),
            'filters' => [
                'q' => trim((string) ($filters['q'] ?? '')),
                'company' => $companyId ? (string) $companyId : '',
                'membership' => $kind ?? '',
                'superadmin' => $filters['superadmin'] ?? '',
                'verified' => $filters['verified'] ?? '',
                'locale' => $filters['locale'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
                'sort' => $sort,
                'dir' => $dir,
            ],
            'companies' => Company::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Company $c) => ['value' => (string) $c->id, 'label' => $c->name])->values(),
        ]);
    }

    /**
     * Dodeli ali odvzame vlogo superadmina (ne sebi – tako vedno ostane vsaj en superadmin).
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['is_superadmin' => ['required', 'boolean']]);

        if ($user->id === $request->user()?->id) {
            throw ValidationException::withMessages(['is_superadmin' => __('Sebi ne morete spremeniti vloge superadmina.')]);
        }

        $granted = (bool) $data['is_superadmin'];

        if ($user->is_superadmin !== $granted) {
            $user->forceFill(['is_superadmin' => $granted])->save();

            Audit::record($granted ? 'user.superadmin_granted' : 'user.superadmin_revoked', null,
                $granted
                    ? __(':name (:email) je postal superadmin.', ['name' => $user->name, 'email' => $user->email])
                    : __(':name (:email) ni več superadmin.', ['name' => $user->name, 'email' => $user->email]), $user);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $user->is_superadmin
            ? __(':user je superadmin.', ['user' => $user->name])
            : __(':user ni več superadmin.', ['user' => $user->name])]);

        return back();
    }
}

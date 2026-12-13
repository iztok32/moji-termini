<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Vsi uporabniki platforme (samo superadmin).
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('q')->toString());

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->whereRaw('lower(name) like ?', ['%'.mb_strtolower($search).'%'])
                ->orWhereRaw('lower(email) like ?', ['%'.mb_strtolower($search).'%'])))
            ->orderBy('name')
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
                'memberships' => ($memberships[$user->id] ?? collect())->map(fn (Membership $m) => [
                    'company_id' => $m->company_id,
                    'company' => $m->company->name,
                    'role' => $m->role->name,
                    'is_active' => $m->is_active && $m->company->is_active,
                ])->values(),
            ]),
            'filters' => ['q' => $search],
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

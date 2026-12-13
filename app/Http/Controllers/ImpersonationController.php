<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Membership;
use App\Models\User;
use App\Services\Impersonation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Superadmin prevzame pogled uporabnika (lastnika, zaposlenega ali stranke) in se vrne nazaj.
 */
class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        abort_unless(Impersonation::canImpersonate($admin, $user), 403, __('Pogleda tega uporabnika ni mogoče prevzeti.'));

        $request->validate(['company' => ['nullable', 'integer', 'exists:companies,id']]);
        $companyId = $request->integer('company');

        Impersonation::start($admin, $user, $companyId > 0 ? Company::findOrFail($companyId) : null);

        return redirect()->route('dashboard');
    }

    /**
     * Aktivni člani podjetja po vlogah (lastnik prvi), za izbiro, čigav pogled prevzeti.
     */
    public function targets(Company $company): JsonResponse
    {
        $memberships = Membership::query()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->whereHas('user', fn ($q) => $q->where('is_superadmin', false))
            ->with(['user', 'role'])
            ->get()
            ->sortBy(fn (Membership $m) => [$m->role->sort_order, mb_strtolower($m->user->name)]);

        return response()->json([
            'company_active' => $company->is_active,
            'roles' => $memberships->groupBy('role_id')->map(fn ($group) => [
                'role' => $group->first()->role->name,
                'members' => $group->map(fn (Membership $m) => [
                    'id' => $m->user_id,
                    'name' => $m->user->name,
                    'email' => $m->user->email,
                ])->values(),
            ])->values(),
        ]);
    }

    public function stop(): RedirectResponse
    {
        $admin = Impersonation::stop();

        if ($admin === null) {
            return redirect()->route('dashboard');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spet ste prijavljeni kot :name.', ['name' => $admin->name])]);

        return redirect()->to(Impersonation::pullReturnUrl());
    }
}

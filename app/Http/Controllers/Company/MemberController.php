<?php

namespace App\Http\Controllers\Company;

use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use App\Services\MemberManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function __construct(private MemberManager $members) {}

    public function index(Request $request): Response
    {
        $actor = $this->actor($request);
        $company = $this->company($request);
        /** @var User $user */
        $user = $request->user();

        $memberships = Membership::query()
            ->where('company_id', $company->id)
            ->with(['user', 'role'])
            ->get()
            ->sortBy(fn (Membership $m) => [$m->role->sort_order, mb_strtolower($m->user->name)])
            ->values();

        $invitations = Invitation::query()
            ->pending()
            ->with(['role', 'inviter'])
            ->orderBy('email')
            ->get();

        return Inertia::render('company/members/index', [
            'members' => $memberships->map(fn (Membership $m) => [
                'user_id' => $m->user_id,
                'name' => $m->user->name,
                'email' => $m->user->email,
                'role' => ['id' => $m->role->id, 'name' => $m->role->name, 'type' => $m->role->type->value],
                'is_active' => $m->is_active,
                'joined_at' => $m->joined_at?->format('Y-m-d'),
                'is_self' => $m->user_id === $user->id,
                'can_manage' => $this->members->canManage($actor, $m),
            ]),
            'invitations' => $invitations->map(fn (Invitation $i) => [
                'id' => $i->id,
                'email' => $i->email,
                'role' => $i->role->name,
                'invited_by' => $i->inviter?->name,
                'expires_at' => $i->expires_at->format('Y-m-d'),
                'is_expired' => $i->isExpired(),
                'can_manage' => $this->members->canAssign($actor, $i->role),
            ]),
            'assignable_roles' => array_map(
                fn (Role $role) => ['id' => $role->id, 'name' => $role->name],
                $this->members->assignableRoles($actor),
            ),
            'can' => [
                'invite' => $user->can('members.invite'),
                'edit' => $user->can('members.edit'),
                'remove' => $user->can('members.remove'),
            ],
        ]);
    }

    /**
     * Sprememba vloge ali aktivnosti zaposlenega.
     */
    public function update(Request $request, int $member): RedirectResponse
    {
        $data = $request->validate([
            'role_id' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $actor = $this->actor($request);
        $membership = $this->membership($request, $member);

        if (array_key_exists('role_id', $data)) {
            $this->members->changeRole($actor, $membership, Role::findOrFail($request->integer('role_id')));
        }

        if (array_key_exists('is_active', $data)) {
            $this->members->setActive($actor, $membership, (bool) $data['is_active']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spremembe so shranjene.')]);

        return back();
    }

    public function destroy(Request $request, int $member): RedirectResponse
    {
        $this->members->remove($this->actor($request), $this->membership($request, $member));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Zaposleni je odstranjen iz podjetja.')]);

        return back();
    }

    private function membership(Request $request, int $userId): Membership
    {
        return Membership::query()
            ->where('company_id', $this->company($request)->id)
            ->where('user_id', $userId)
            ->with('role')
            ->firstOrFail();
    }
}

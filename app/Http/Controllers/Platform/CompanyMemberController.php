<?php

namespace App\Http\Controllers\Platform;

use App\Authorization\CompanyContext;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use App\Services\MemberManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Superadmin ureja zaposlene in vabila poljubnega podjetja (brez vstopa v podjetje).
 * Pravila so ista kot v podjetju (MemberManager); superadmin deluje kot lastnik,
 * podjetje pa mora še vedno imeti vsaj enega aktivnega lastnika.
 */
class CompanyMemberController extends Controller
{
    public function __construct(private MemberManager $members) {}

    /**
     * Sprememba vloge ali aktivnosti zaposlenega.
     */
    public function update(Request $request, Company $company, int $member): RedirectResponse
    {
        $data = $request->validate([
            'role_id' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $actor = $this->actor($request, $company);
        $membership = $this->membership($company, $member);

        if (array_key_exists('role_id', $data)) {
            $this->members->changeRole($actor, $membership, $this->role($company, (int) $data['role_id']));
        }

        if (array_key_exists('is_active', $data)) {
            $this->members->setActive($actor, $membership, (bool) $data['is_active']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Spremembe so shranjene.')]);

        return back();
    }

    public function destroy(Request $request, Company $company, int $member): RedirectResponse
    {
        $this->members->remove($this->actor($request, $company), $this->membership($company, $member));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Zaposleni je odstranjen iz podjetja.')]);

        return back();
    }

    public function invite(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'role_id' => ['required', 'integer'],
        ]);

        $invitation = $this->members->invite(
            $this->actor($request, $company),
            (string) $data['email'],
            $this->role($company, (int) $data['role_id']),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vabilo je poslano na :email.', ['email' => $invitation->email])]);

        return back();
    }

    public function resendInvitation(Request $request, Company $company, int $invitation): RedirectResponse
    {
        $this->members->resend($this->actor($request, $company), $this->invitation($company, $invitation));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vabilo je ponovno poslano.')]);

        return back();
    }

    public function cancelInvitation(Request $request, Company $company, int $invitation): RedirectResponse
    {
        $this->members->cancel($this->actor($request, $company), $this->invitation($company, $invitation));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vabilo je preklicano.')]);

        return back();
    }

    /**
     * Superadmin kot akter v danem podjetju (ne glede na njegovo aktivno podjetje).
     */
    public static function actorFor(User $admin, Company $company): CompanyContext
    {
        $membership = Membership::query()
            ->where('company_id', $company->id)
            ->where('user_id', $admin->id)
            ->with('role')
            ->first();

        return new CompanyContext($admin, $company, $membership);
    }

    private function actor(Request $request, Company $company): CompanyContext
    {
        /** @var User $admin */
        $admin = $request->user();

        return self::actorFor($admin, $company);
    }

    // Zapisi podjetja brez globalnega scope-a (ta velja za aktivno podjetje superadmina)
    private function membership(Company $company, int $userId): Membership
    {
        return Membership::query()
            ->where('company_id', $company->id)
            ->where('user_id', $userId)
            ->with(['role', 'user'])
            ->firstOrFail();
    }

    private function role(Company $company, int $roleId): Role
    {
        return Role::withoutGlobalScopes()->where('company_id', $company->id)->findOrFail($roleId);
    }

    private function invitation(Company $company, int $invitationId): Invitation
    {
        return Invitation::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->pending()
            ->with('role')
            ->findOrFail($invitationId);
    }
}

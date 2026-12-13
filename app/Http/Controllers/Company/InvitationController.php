<?php

namespace App\Http\Controllers\Company;

use App\Models\Invitation;
use App\Models\Role;
use App\Services\MemberManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InvitationController extends Controller
{
    public function __construct(private MemberManager $members) {}

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'role_id' => ['required', 'integer'],
        ]);

        // Vloga iz drugega podjetja ni vidna (globalni scope) → napaka validacije
        $role = Role::find($request->integer('role_id'));

        if ($role === null) {
            return back()->withErrors(['role_id' => __('Izberite vlogo.')]);
        }

        $invitation = $this->members->invite($this->actor($request), (string) $data['email'], $role);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vabilo je poslano na :email.', ['email' => $invitation->email])]);

        return back();
    }

    public function resend(Request $request, Invitation $invitation): RedirectResponse
    {
        abort_if($invitation->accepted_at !== null, 404);

        $this->members->resend($this->actor($request), $invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vabilo je ponovno poslano.')]);

        return back();
    }

    public function destroy(Request $request, Invitation $invitation): RedirectResponse
    {
        abort_if($invitation->accepted_at !== null, 404);

        $this->members->cancel($this->actor($request), $invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vabilo je preklicano.')]);

        return back();
    }
}

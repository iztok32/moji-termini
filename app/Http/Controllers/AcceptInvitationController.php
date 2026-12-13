<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use App\Services\MemberManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Javna stran vabila in sprejem. Gost se prijavi ali registrira in se vrne sem (url.intended).
 */
class AcceptInvitationController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $invitation = Invitation::findByToken($token);
        $user = $request->user();

        if ($invitation === null) {
            return Inertia::render('auth/invitation', ['invitation' => null, 'problem' => __('Vabilo ne obstaja ali je bilo preklicano.')]);
        }

        if (! $user instanceof User) {
            // Po prijavi ali registraciji se uporabnik vrne na to stran
            $request->session()->put('url.intended', $request->fullUrl());
        }

        $company = Company::findOrFail($invitation->company_id);

        return Inertia::render('auth/invitation', [
            'token' => $token,
            'invitation' => [
                'company' => $company->name,
                'role' => $invitation->role->name,
                'email' => $invitation->email,
                'expires_at' => $invitation->expires_at->format('Y-m-d'),
                'has_account' => User::query()->whereRaw('lower(email) = ?', [$invitation->email])->exists(),
            ],
            'problem' => MemberManager::acceptProblem($invitation, $user instanceof User ? $user : null),
        ]);
    }

    public function accept(Request $request, string $token, MemberManager $members): RedirectResponse
    {
        $invitation = Invitation::findByToken($token) ?? abort(404);
        /** @var User $user */
        $user = $request->user();

        $company = $members->accept($invitation, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Dobrodošli v podjetju :company.', ['company' => $company->name])]);

        return to_route('dashboard');
    }
}

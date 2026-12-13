<?php

namespace App\Http\Controllers;

use App\Authorization\CompanyContextResolver;
use App\Models\Company;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SwitchCompanyController extends Controller
{
    /**
     * Zamenja aktivno podjetje uporabnika.
     */
    public function __invoke(Request $request, Company $company, CompanyContextResolver $contexts): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($contexts->canEnter($user, $company), 403);

        $user->forceFill(['current_company_id' => $company->id])->save();
        $contexts->forget($user);

        // Vstop superadmina v podjetje, kjer ni član, je viden v dnevniku podjetja
        if ($user->is_superadmin && $contexts->for($user)->membership === null) {
            Audit::record('superadmin.entered_company', $company,
                __('Superadmin :user (:email) je vstopil v podjetje.', ['user' => $user->name, 'email' => $user->email]), $company);
        }

        return redirect()->route('dashboard');
    }
}

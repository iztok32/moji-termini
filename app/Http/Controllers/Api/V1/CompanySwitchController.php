<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\CompanyContextResolver;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Zamenjava aktivnega podjetja v aplikaciji (velja tudi za splet – shranjeno je pri uporabniku).
 */
class CompanySwitchController extends Controller
{
    public function __invoke(Request $request, Company $company, CompanyContextResolver $contexts): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Superadmin vstopa v tuja podjetja v spletni administraciji, v aplikaciji samo v svoja
        abort_unless($contexts->accessibleCompanies($user)->contains('id', $company->id), 403);

        $user->forceFill(['current_company_id' => $company->id])->save();
        $contexts->forget($user);

        return response()->json(['user' => ApiPresenter::user($user)]);
    }
}

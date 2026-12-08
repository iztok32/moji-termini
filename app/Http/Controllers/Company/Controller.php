<?php

namespace App\Http\Controllers\Company;

use App\Authorization\CompanyContext;
use App\Authorization\CompanyContextResolver;
use App\Http\Controllers\Controller as BaseController;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Osnova za kontrolerje podjetja (poti z middlewarom company – aktivno podjetje vedno obstaja).
 */
abstract class Controller extends BaseController
{
    protected function actor(Request $request): CompanyContext
    {
        /** @var User $user */
        $user = $request->user();

        return app(CompanyContextResolver::class)->for($user);
    }

    protected function company(Request $request): Company
    {
        return $this->actor($request)->company ?? abort(403);
    }
}

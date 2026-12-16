<?php

namespace App\Http\Controllers;

use App\Authorization\CompanyContextResolver;
use App\Dashboard\Dashboard;
use App\Dashboard\DashboardContext;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Nadzorna plošča aktivnega podjetja: postavitev gradnikov takoj, podatki naknadno
 * (deferred), da se stran odpre hitro tudi pri velikih podjetjih.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, Dashboard $dashboard): Response
    {
        /** @var User $user */
        $user = $request->user();
        $actor = app(CompanyContextResolver::class)->for($user);

        if ($actor->company === null) {
            return Inertia::render('dashboard', ['layout' => [], 'widgets' => (object) []]);
        }

        $context = new DashboardContext($actor, $actor->company);

        return Inertia::render('dashboard', [
            'layout' => $dashboard->layout($context),
            'widgets' => Inertia::defer(fn () => $dashboard->data($context)),
        ]);
    }
}

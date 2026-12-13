<?php

namespace App\Http\Middleware;

use App\Services\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Med prevzemom pogleda: odjava vrne superadmina, občutljiva dejanja računa so zaprta,
 * prevzem pa se konča, če superadmin medtem ni več superadmin.
 */
class RestrictImpersonation
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Impersonation::active()) {
            return $next($request);
        }

        if (Impersonation::impersonator() === null) {
            Impersonation::stop();
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        $route = $request->route();

        if ($route?->named('logout')) {
            Impersonation::stop();

            return redirect()->to(Impersonation::pullReturnUrl());
        }

        if ($route?->named(...Impersonation::BLOCKED_ROUTES)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Med prevzemom pogleda tega ni mogoče narediti.')]);

            return redirect()->back(fallback: route('dashboard'));
        }

        return $next($request);
    }
}

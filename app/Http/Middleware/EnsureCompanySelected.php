<?php

namespace App\Http\Middleware;

use App\Authorization\CompanyContextResolver;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Poti podjetja zahtevajo aktivno podjetje (aktivno članstvo v aktivnem podjetju ali superadmina,
 * ki je vstopil v podjetje). Brez njega uporabnik pristane na nadzorni plošči.
 */
class EnsureCompanySelected
{
    public function __construct(private CompanyContextResolver $contexts) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $this->contexts->for($user)->company === null) {
            if ($request->expectsJson()) {
                abort(403, __('Ni izbranega podjetja.'));
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => __('Niste aktiven član nobenega podjetja.')]);

            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}

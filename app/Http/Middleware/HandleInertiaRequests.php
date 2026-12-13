<?php

namespace App\Http\Middleware;

use App\Authorization\CompanyContextResolver;
use App\Authorization\NavigationBuilder;
use App\Models\Company;
use App\Models\User;
use App\Services\Impersonation;
use App\Support\SocialProviders;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'locales' => config('app.locales'),
            'auth' => fn () => $user instanceof User ? $this->auth($user) : [
                'user' => null,
                'company' => null,
                'companies' => [],
                'permissions' => [],
            ],
            // Prevzem pogleda: ime superadmina za pasico z gumbom za vrnitev
            'impersonator' => fn () => ($admin = Impersonation::impersonator()) ? ['name' => $admin->name] : null,
            // Ponudniki prijave z enotnim računom, ki imajo vpisane ključe
            'socialProviders' => fn () => array_map(
                fn (string $key) => ['key' => $key, 'label' => SocialProviders::label($key)],
                SocialProviders::enabled(),
            ),
            'navigation' => fn () => $user instanceof User ? app(NavigationBuilder::class)->forUser($user) : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Uporabnik, aktivno podjetje z vlogo, podjetja za preklop in pravice v aktivnem podjetju.
     *
     * @return array<string, mixed>
     */
    private function auth(User $user): array
    {
        $contexts = app(CompanyContextResolver::class);
        $context = $contexts->for($user);
        $company = $context->company;
        $role = $context->role();

        return [
            'user' => $user,
            'company' => $company ? [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
                'plan' => $company->plan->key,
                'role' => $role ? ['id' => $role->id, 'name' => $role->name, 'type' => $role->type->value] : null,
            ] : null,
            'companies' => $contexts->accessibleCompanies($user)
                ->map(fn (Company $c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug])
                ->all(),
            'permissions' => $context->permissions(),
        ];
    }
}

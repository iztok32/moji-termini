<?php

namespace App\Authorization;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Meni se izpelje iz registra modulov: element je viden, če ima uporabnik <modul>.view
 * v aktivnem podjetju (kar vključuje tudi, da podjetje modul ima). Poti, ki še ne obstaja,
 * meni preskoči. Isti graditelj se uporabi za predogled menija vloge.
 *
 * @phpstan-type NavItem array{title: string, href: string, icon: string}
 * @phpstan-type NavGroup array{key: string, label: string, items: list<NavItem>}
 */
final class NavigationBuilder
{
    public function __construct(private CompanyContextResolver $contexts) {}

    /**
     * @return list<NavGroup>
     */
    public function forUser(User $user): array
    {
        $groups = [];

        $company = $this->contexts->for($user)->company;

        $groups[] = [
            'key' => 'main',
            'label' => $company->name ?? __('Moji termini'),
            'items' => [
                ['title' => __('Nadzorna plošča'), 'href' => route('dashboard', absolute: false), 'icon' => 'layout-grid'],
                // Rezervacije uporabnika kot stranke (pri vseh podjetjih)
                ['title' => __('Moje rezervacije'), 'href' => route('my-bookings', absolute: false), 'icon' => 'calendar-check'],
                ...$this->companyItems($this->contexts->for($user)->permissions()),
            ],
        ];

        if ($user->is_superadmin) {
            $platform = $this->platformItems();

            if ($platform !== []) {
                $groups[] = ['key' => 'platform', 'label' => __('Platforma'), 'items' => $platform];
            }
        }

        return $groups;
    }

    /**
     * Elementi menija podjetja za dani nabor pravic (tudi za predogled vloge).
     *
     * @param  list<string>  $permissions
     * @return list<NavItem>
     */
    public function companyItems(array $permissions): array
    {
        $modules = array_filter(
            ModuleRegistry::modules(),
            fn (array $module, string $key) => isset($module['nav'])
                && in_array("{$key}.view", $permissions, true)
                && Route::has($module['nav']['route']),
            ARRAY_FILTER_USE_BOTH,
        );

        uasort($modules, fn (array $a, array $b) => $a['nav']['order'] <=> $b['nav']['order']);

        return array_values(array_map(fn (array $module) => [
            'title' => __($module['label']),
            'href' => route($module['nav']['route'], absolute: false),
            'icon' => $module['nav']['icon'],
        ], $modules));
    }

    /**
     * @return list<NavItem>
     */
    private function platformItems(): array
    {
        /** @var list<array{label: string, route: string, icon: string}> $items */
        $items = config('modules.platform_nav', []);

        return array_values(array_map(fn (array $item) => [
            'title' => __($item['label']),
            'href' => route($item['route'], absolute: false),
            'icon' => $item['icon'],
        ], array_filter($items, fn (array $item) => Route::has($item['route']))));
    }
}

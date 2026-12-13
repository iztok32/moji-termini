<?php

namespace App\Http\Controllers\Platform;

use App\Authorization\ModuleRegistry;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pregled registra modulov (samo branje; moduli so definirani v config/modules.php,
 * katere vsebuje paket, se ureja pri paketu).
 */
class ModuleController extends Controller
{
    public function index(): Response
    {
        $plans = Plan::query()->ordered()->withCount('companies')->get();

        return Inertia::render('platform/modules/index', [
            'plans' => CompanyController::plans(),
            'companies_per_plan' => $plans->mapWithKeys(fn (Plan $plan) => [
                $plan->key => (int) $plan->getAttribute('companies_count'),
            ]),
            'modules' => collect(ModuleRegistry::modules())->map(fn (array $module, string $key) => [
                'key' => $key,
                'label' => __($module['label']),
                'plans' => $plans
                    ->filter(fn (Plan $plan) => in_array($key, ModuleRegistry::modulesForPlan($plan), true))
                    ->map(fn (Plan $plan) => $plan->key)
                    ->values(),
                'permissions' => array_map(fn (string $action) => [
                    'key' => "{$key}.{$action}",
                    'label' => ModuleRegistry::actionLabel($action),
                ], $module['actions']),
            ])->values(),
        ]);
    }
}

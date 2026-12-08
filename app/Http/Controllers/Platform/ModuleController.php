<?php

namespace App\Http\Controllers\Platform;

use App\Authorization\ModuleRegistry;
use App\Enums\Plan;
use App\Http\Controllers\Controller;
use App\Models\Company;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pregled registra modulov (samo branje; moduli so definirani v config/modules.php).
 */
class ModuleController extends Controller
{
    public function index(): Response
    {
        $plans = Plan::cases();

        return Inertia::render('platform/modules/index', [
            'plans' => CompanyController::plans(),
            'companies_per_plan' => collect($plans)->mapWithKeys(fn (Plan $plan) => [
                $plan->value => Company::query()->where('plan', $plan->value)->count(),
            ]),
            'modules' => collect(ModuleRegistry::modules())->map(fn (array $module, string $key) => [
                'key' => $key,
                'label' => $module['label'],
                'plans' => array_values(array_map(
                    fn (Plan $plan) => $plan->value,
                    array_filter($plans, fn (Plan $plan) => in_array($key, ModuleRegistry::modulesForPlan($plan), true)),
                )),
                'permissions' => array_map(fn (string $action) => [
                    'key' => "{$key}.{$action}",
                    'label' => ModuleRegistry::actionLabel($action),
                ], $module['actions']),
            ])->values(),
        ]);
    }
}

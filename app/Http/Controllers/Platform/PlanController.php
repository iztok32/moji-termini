<?php

namespace App\Http\Controllers\Platform;

use App\Authorization\ModuleRegistry;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Paketi podjetij: cena, ugodnosti za cenik, moduli in omejitve (samo superadmin).
 */
class PlanController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('platform/plans/index', [
            'plans' => Plan::query()->ordered()->withCount('companies')->get()
                ->map(fn (Plan $plan) => [
                    ...self::present($plan),
                    'companies_count' => (int) $plan->getAttribute('companies_count'),
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('platform/plans/edit', [
            'plan' => null,
            'modules' => self::moduleOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $plan = Plan::create($data);

        Audit::record('plan.created', null, __('Ustvarjen paket :plan.', ['plan' => $plan->name]), $plan);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Paket je ustvarjen.')]);

        return to_route('platform.plans.edit', $plan);
    }

    public function edit(Plan $plan): Response
    {
        return Inertia::render('platform/plans/edit', [
            'plan' => [...self::present($plan), 'companies_count' => $plan->companies()->count()],
            'modules' => self::moduleOptions(),
        ]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $this->validated($request, $plan);
        $before = self::auditAttributes($plan);

        $plan->update($data);

        $changes = Audit::diff($before, self::auditAttributes($plan));

        if ($changes !== []) {
            Audit::record('plan.updated', null, __('Spremenjen paket :plan.', ['plan' => $plan->name]), $plan, $changes);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Paket je shranjen.')]);

        return back();
    }

    /**
     * Brisanje je mogoče samo, če paketa nima nobeno podjetje; sicer ga deaktivirajte.
     */
    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->companies()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Paket imajo podjetja, zato ga ni mogoče izbrisati. Lahko ga deaktivirate.')]);

            return back();
        }

        $plan->delete();

        Audit::record('plan.deleted', null, __('Izbrisan paket :plan.', ['plan' => $plan->name]), $plan);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Paket je izbrisan.')]);

        return to_route('platform.plans.index');
    }

    /**
     * Preverjeni podatki obrazca; cene pridejo v evrih in se shranijo v centih.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Plan $plan): array
    {
        $data = $request->validate([
            // Ključ je stalen (shranjen pri podjetjih in v dnevniku), zato samo ob ustvarjanju
            'key' => $plan
                ? ['prohibited']
                : ['required', 'string', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('plans', 'key')],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_monthly' => ['required', 'numeric', 'min:0', 'max:100000'],
            'price_yearly' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'features' => ['present', 'array', 'max:20'],
            'features.*' => ['required', 'string', 'max:200'],
            'modules' => ['present', 'array'],
            'modules.*' => ['string', Rule::in(array_keys(ModuleRegistry::modules()))],
            'max_members' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'max_offers' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'is_active' => ['required', 'boolean'],
            'is_public' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
        ], [
            'key.regex' => __('Ključ sme vsebovati samo male črke, številke in vezaje.'),
        ]);

        $cents = fn (mixed $euros) => $euros === null || $euros === '' ? null : (int) round(((float) $euros) * 100);

        /** @var list<string> $modules */
        $modules = $data['modules'];
        /** @var list<string> $features */
        $features = $data['features'];

        return [
            ...($plan ? [] : ['key' => (string) $data['key']]),
            'name' => trim((string) $data['name']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'price_monthly' => $cents($data['price_monthly']) ?? 0,
            'price_yearly' => $cents($data['price_yearly'] ?? null),
            'features' => array_values(array_filter(array_map('trim', $features))),
            // V vrstnem redu registra modulov
            'modules' => array_values(array_intersect(array_keys(ModuleRegistry::modules()), $modules)),
            'max_members' => $data['max_members'] ?? null,
            'max_offers' => $data['max_offers'] ?? null,
            'is_active' => (bool) $data['is_active'],
            'is_public' => (bool) $data['is_public'],
            'is_featured' => (bool) $data['is_featured'],
            'sort_order' => (int) $data['sort_order'],
        ];
    }

    /**
     * Paket za Inertio (cene v centih).
     *
     * @return array<string, mixed>
     */
    public static function present(Plan $plan): array
    {
        return [
            'id' => $plan->id,
            'key' => $plan->key,
            'name' => $plan->name,
            'description' => $plan->description,
            'price_monthly' => $plan->price_monthly,
            'price_yearly' => $plan->price_yearly,
            'features' => $plan->features,
            'modules' => $plan->modules,
            'max_members' => $plan->max_members,
            'max_offers' => $plan->max_offers,
            'is_active' => $plan->is_active,
            'is_public' => $plan->is_public,
            'is_featured' => $plan->is_featured,
            'sort_order' => $plan->sort_order,
        ];
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    private static function moduleOptions(): array
    {
        return array_map(
            fn (string $key, array $module) => ['key' => $key, 'label' => __($module['label'])],
            array_keys(ModuleRegistry::modules()),
            ModuleRegistry::modules(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function auditAttributes(Plan $plan): array
    {
        return [
            'name' => $plan->name,
            'description' => $plan->description,
            'price_monthly' => $plan->price_monthly,
            'price_yearly' => $plan->price_yearly,
            'features' => implode(' | ', $plan->features),
            'modules' => implode(', ', $plan->modules),
            'max_members' => $plan->max_members,
            'max_offers' => $plan->max_offers,
            'is_active' => $plan->is_active,
            'is_public' => $plan->is_public,
            'is_featured' => $plan->is_featured,
            'sort_order' => $plan->sort_order,
        ];
    }
}

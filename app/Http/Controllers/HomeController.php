<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Plan;
use App\Models\ResourceType;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Domača stran platforme: predstavitev in seznam podjetij, pri katerih je mogoče rezervirati.
 */
class HomeController extends Controller
{
    /** Največ toliko podjetij prikažemo na domači strani. */
    private const COMPANY_LIMIT = 12;

    public function index(): Response
    {
        $companies = Company::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        // Domača stran ni vezana na aktivno podjetje, zato scope podjetja ne velja
        /** @var Collection<int, Collection<int, ResourceType>> $types */
        $types = ResourceType::withoutGlobalScope('company')
            ->whereIn('company_id', $companies->pluck('id'))
            ->where('is_active', true)
            ->ordered()
            ->get(['id', 'company_id', 'name', 'icon', 'color', 'display_order'])
            ->groupBy('company_id');

        return Inertia::render('welcome', [
            // Cenik za podjetja: samo aktivni in javni paketi
            'plans' => Plan::query()->where('is_active', true)->where('is_public', true)->ordered()->get()
                ->map(fn (Plan $plan) => [
                    'key' => $plan->key,
                    'name' => $plan->name,
                    'description' => $plan->description,
                    'price_monthly' => $plan->price_monthly,
                    'price_yearly' => $plan->price_yearly,
                    'features' => $plan->features,
                    'max_members' => $plan->max_members,
                    'max_offers' => $plan->max_offers,
                    'is_featured' => $plan->is_featured,
                ]),
            'companies' => $companies
                ->filter(fn (Company $c) => $types->has($c->id))
                ->take(self::COMPANY_LIMIT)
                ->map(fn (Company $c) => [
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'types' => $types->get($c->id, collect())
                        ->map(fn (ResourceType $t) => [
                            'name' => $t->name,
                            'icon' => $t->icon,
                            'color' => $t->color,
                        ])
                        ->values(),
                ])
                ->values(),
        ]);
    }
}

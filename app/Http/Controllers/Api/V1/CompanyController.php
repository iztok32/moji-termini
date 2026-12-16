<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ResourceType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Javni imenik podjetij in ponudba podjetja (enako kot domača stran in stran podjetja).
 */
class CompanyController extends Controller
{
    private const LIMIT = 100;

    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $companies = Company::query()
            ->where('is_active', true)
            ->when($q !== '', fn ($query) => $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($q).'%']))
            ->whereIn('id', ResourceType::withoutGlobalScope('company')->select('company_id')->where('is_active', true))
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'slug']);

        // Imenik ni vezan na aktivno podjetje, zato scope podjetja ne velja
        $types = ResourceType::withoutGlobalScope('company')
            ->whereIn('company_id', $companies->pluck('id'))
            ->where('is_active', true)
            ->ordered()
            ->get()
            ->groupBy('company_id');

        return response()->json([
            'data' => $companies->map(fn (Company $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'types' => $types->get($c->id, collect())->map(fn (ResourceType $t) => [
                    'name' => $t->name,
                    'icon' => $t->icon,
                    'color' => $t->color,
                    'booking_mode' => $t->booking_mode->value,
                ])->values(),
            ])->values(),
        ]);
    }

    public function show(Company $company): JsonResponse
    {
        abort_unless($company->is_active, 404);

        $types = ResourceType::withoutGlobalScope('company')
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->ordered()
            ->get()
            ->map(fn (ResourceType $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'description' => $t->description,
                'icon' => $t->icon,
                'color' => $t->color,
                'booking_mode' => $t->booking_mode->value,
                'mode_label' => $t->booking_mode->label(),
                'allow_guests' => $t->allow_guests,
                'requires_approval' => $t->requires_approval,
            ])
            ->values();

        return response()->json([
            'company' => ['id' => $company->id, 'name' => $company->name, 'slug' => $company->slug],
            'types' => $types,
        ]);
    }
}

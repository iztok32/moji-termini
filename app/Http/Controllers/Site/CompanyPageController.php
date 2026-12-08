<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ResourceType;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Javna stran podjetja (moji-termini.si/{podjetje}): ponudba, ki jo stranke lahko rezervirajo.
 */
class CompanyPageController extends Controller
{
    public function show(Company $company): Response
    {
        abort_unless($company->is_active, 404);

        // Javna stran: scope aktivnega podjetja ne velja (stranka je lahko prijavljena drugje)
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
                'mode_label' => $t->booking_mode->label(),
                'allow_guests' => $t->allow_guests,
                'requires_approval' => $t->requires_approval,
            ])
            ->values();

        return Inertia::render('site/company', [
            'company' => ['name' => $company->name, 'slug' => $company->slug],
            'types' => $types,
        ]);
    }
}

<?php

namespace App\Actions\Companies;

use App\Authorization\RoleTemplates;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Ustvari podjetje z vlogami iz predlog in lastnikom (brez lastnika, če ga bo povabila platforma).
 */
final class CreateCompany
{
    public function __construct(private AddMember $addMember) {}

    public function handle(string $name, string $slug, Plan $plan, ?User $owner): Company
    {
        return DB::transaction(function () use ($name, $slug, $plan, $owner) {
            $company = Company::create([
                'name' => $name,
                'slug' => $slug,
                'plan_id' => $plan->id,
                'is_active' => true,
            ]);

            foreach (RoleTemplates::all() as $order => $template) {
                $role = $company->roles()->create([
                    'name' => $template['name'],
                    'type' => $template['type'],
                    'description' => $template['description'],
                    'sort_order' => $order,
                ]);

                $role->syncPermissions($template['permissions']);
            }

            if ($owner !== null) {
                $this->addMember->handle($company, $owner, RoleTemplates::OWNER);
            }

            return $company;
        });
    }
}

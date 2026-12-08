<?php

namespace App\Authorization;

use App\Models\Company;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Razreši aktivno podjetje uporabnika in ga hrani do konca zahteve (scoped singleton).
 *
 * Pravila:
 * - član ima dostop samo do aktivnih podjetij, v katerih je aktiven član;
 * - neveljavno ali prazno aktivno podjetje se zamenja s prvim dostopnim (in shrani);
 * - superadmin lahko vstopi v katerokoli podjetje, a se mu ga ne izbere samodejno.
 */
final class CompanyContextResolver
{
    /** @var array<int, CompanyContext> */
    private array $contexts = [];

    public function for(User $user): CompanyContext
    {
        return $this->contexts[$user->id] ??= $this->resolve($user);
    }

    /**
     * Pozabi razrešen kontekst (po preklopu podjetja ali spremembi članstva).
     */
    public function forget(User|int $user): void
    {
        unset($this->contexts[$user instanceof User ? $user->id : $user]);
    }

    public function canEnter(User $user, Company $company): bool
    {
        if ($user->is_superadmin) {
            return true;
        }

        return $company->is_active && $this->activeMembership($user, $company->id) !== null;
    }

    /**
     * Podjetja, med katerimi uporabnik lahko preklaplja (superadmin: samo tista, kjer je član,
     * in trenutno; ostala izbere v administraciji platforme).
     *
     * @return Collection<int, Company>
     */
    public function accessibleCompanies(User $user): Collection
    {
        $companies = Company::query()
            ->where('is_active', true)
            ->whereIn('id', Membership::query()
                ->select('company_id')
                ->where('user_id', $user->id)
                ->where('is_active', true))
            ->orderBy('name')
            ->get();

        $current = $this->for($user)->company;

        if ($current !== null && ! $companies->contains('id', $current->id)) {
            $companies->push($current);
        }

        return $companies->values();
    }

    private function resolve(User $user): CompanyContext
    {
        if ($user->is_superadmin) {
            $company = $user->current_company_id ? Company::find($user->current_company_id) : null;

            return new CompanyContext($user, $company, $company ? $this->activeMembership($user, $company->id) : null);
        }

        $membership = $user->current_company_id
            ? $this->activeMembership($user, $user->current_company_id)
            : null;

        if ($membership === null) {
            $membership = Membership::query()
                ->join('companies', 'companies.id', '=', 'company_user.company_id')
                ->where('company_user.user_id', $user->id)
                ->where('company_user.is_active', true)
                ->where('companies.is_active', true)
                ->orderBy('companies.name')
                ->select('company_user.*')
                ->first();

            $companyId = $membership?->company_id;

            if ($user->current_company_id !== $companyId) {
                $user->forceFill(['current_company_id' => $companyId])->saveQuietly();
            }
        }

        if ($membership === null) {
            return new CompanyContext($user, null, null);
        }

        $membership->loadMissing(['company', 'role']);

        return new CompanyContext($user, $membership->company, $membership);
    }

    private function activeMembership(User $user, int $companyId): ?Membership
    {
        return Membership::query()
            ->where('user_id', $user->id)
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->whereHas('company', fn ($query) => $query->where('is_active', true))
            ->first();
    }
}

<?php

namespace App\Models\Concerns;

use App\Authorization\CompanyContextResolver;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Ločitev podatkov podjetij: poizvedbe so omejene na aktivno podjetje prijavljenega uporabnika,
 * nov zapis dobi company_id aktivnega podjetja.
 *
 * - prijavljen uporabnik brez aktivnega podjetja ne vidi ničesar;
 * - brez prijavljenega uporabnika (konzola, opravila v vrsti, javne strani) scope ne velja –
 *   tam je treba podjetje omejiti izrecno (npr. $company->roles()).
 *
 * @mixin Model
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query) {
            $user = Auth::user();

            if (! $user instanceof User) {
                return;
            }

            $companyId = app(CompanyContextResolver::class)->for($user)->company?->id;

            $companyId === null
                ? $query->whereRaw('1 = 0')
                : $query->where($query->qualifyColumn('company_id'), $companyId);
        });

        static::creating(function ($model) {
            $user = Auth::user();

            if ($model->company_id === null && $user instanceof User) {
                $model->company_id = app(CompanyContextResolver::class)->for($user)->company?->id;
            }
        });
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

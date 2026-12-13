<?php

namespace App\Models;

use App\Authorization\ModuleRegistry;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $plan_id
 * @property-read Plan $plan
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug', 'plan_id', 'is_active'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    /** @var list<string>|null */
    private ?array $enabledModulesCache = null;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Ali paket dovoli še enega zaposlenega (aktivni člani + odprta vabila).
     */
    public function canAddMember(): bool
    {
        $limit = $this->plan->max_members;

        if ($limit === null) {
            return true;
        }

        $members = $this->members()->wherePivot('is_active', true)->count();
        $invitations = Invitation::withoutGlobalScopes()->where('company_id', $this->id)->pending()
            ->where('expires_at', '>', now())->count();

        return $members + $invitations < $limit;
    }

    /**
     * Ali paket dovoli še eno ponudbo (tip rezervacij).
     */
    public function canAddOffer(): bool
    {
        $limit = $this->plan->max_offers;

        return $limit === null
            || ResourceType::withoutGlobalScopes()->where('company_id', $this->id)->count() < $limit;
    }

    /**
     * Vloge podjetja (brez globalnega scope-a, da delujejo tudi izven aktivnega podjetja).
     *
     * @return HasMany<Role, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(Role::class)->withoutGlobalScopes()->orderBy('sort_order');
    }

    /**
     * @return BelongsToMany<User, $this, Membership, 'membership'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(Membership::class)
            ->as('membership')
            ->withPivot(['role_id', 'is_active', 'joined_at'])
            ->withTimestamps();
    }

    /**
     * Ponudba podjetja (brez scope-a aktivnega podjetja, izbrisane izločene).
     *
     * @return HasMany<ResourceType, $this>
     */
    public function resourceTypes(): HasMany
    {
        return $this->hasMany(ResourceType::class)->withoutGlobalScope('company');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->withoutGlobalScope('company');
    }

    /**
     * @return HasMany<CompanyModule, $this>
     */
    public function moduleOverrides(): HasMany
    {
        return $this->hasMany(CompanyModule::class);
    }

    /**
     * Moduli, ki so podjetju na voljo: paket + izjeme superadmina.
     *
     * @return list<string>
     */
    public function enabledModules(): array
    {
        if ($this->enabledModulesCache !== null) {
            return $this->enabledModulesCache;
        }

        $modules = ModuleRegistry::modulesForPlan($this->plan);

        foreach ($this->moduleOverrides as $override) {
            if (ModuleRegistry::module($override->module) === null) {
                continue;
            }

            $modules = $override->enabled
                ? array_values(array_unique([...$modules, $override->module]))
                : array_values(array_diff($modules, [$override->module]));
        }

        return $this->enabledModulesCache = $modules;
    }

    public function hasModule(string $module): bool
    {
        return in_array($module, $this->enabledModules(), true);
    }

    /**
     * Nastavi izjemo od paketa; null odstrani izjemo (velja paket).
     */
    public function setModule(string $module, ?bool $enabled): void
    {
        if ($enabled === null) {
            $this->moduleOverrides()->where('module', $module)->delete();
        } else {
            $this->moduleOverrides()->updateOrCreate(['module' => $module], ['enabled' => $enabled]);
        }

        $this->unsetRelation('moduleOverrides');
        $this->enabledModulesCache = null;
    }
}

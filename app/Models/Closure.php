<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\InheritsCompanyFromType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Zaprtje / odsotnost. Obseg: vir, cel tip ali celotno podjetje (oboje null).
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $resource_type_id
 * @property int|null $resource_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property string|null $reason
 */
#[Fillable(['company_id', 'resource_type_id', 'resource_id', 'starts_at', 'ends_at', 'reason'])]
class Closure extends Model
{
    use BelongsToCompany, InheritsCompanyFromType;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ResourceType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(ResourceType::class, 'resource_type_id')->withoutGlobalScope('company')->withTrashed();
    }

    /**
     * @return BelongsTo<\App\Models\Resource, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class)->withoutGlobalScope('company');
    }

    /**
     * Zaprtja tipa, ki se prekrivajo z intervalom [from, to) in zadevajo podjetje, tip ali
     * katerega od podanih virov.
     *
     * @param  Builder<Closure>  $query
     * @param  list<int>  $resourceIds
     */
    public function scopeAffecting(Builder $query, ResourceType $type, array $resourceIds, Carbon $from, Carbon $to): void
    {
        $query
            ->where('company_id', $type->company_id)
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->where(function (Builder $q) use ($type, $resourceIds) {
                $q->where(fn (Builder $q) => $q->whereNull('resource_type_id')->whereNull('resource_id'))
                    ->orWhere(fn (Builder $q) => $q->where('resource_type_id', $type->id)->whereNull('resource_id'));

                if ($resourceIds) {
                    $q->orWhereIn('resource_id', $resourceIds);
                }
            });
    }

    /** Ali zaprtje velja za vir (oz. za cel tip, ko je $resourceId null). */
    public function appliesTo(?int $resourceId): bool
    {
        return $this->resource_id === null || $this->resource_id === $resourceId;
    }
}

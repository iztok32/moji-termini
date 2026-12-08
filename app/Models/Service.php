<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\InheritsCompanyFromType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Storitev s trajanjem (način "service"), npr. striženje 30 min.
 *
 * @property int $id
 * @property int $company_id
 * @property int $resource_type_id
 * @property string $name
 * @property string|null $description
 * @property int $duration_minutes
 * @property int $buffer_minutes
 * @property string|null $price
 * @property bool $is_active
 * @property int $display_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'company_id', 'resource_type_id', 'name', 'description', 'duration_minutes', 'buffer_minutes',
    'price', 'is_active', 'display_order',
])]
class Service extends Model
{
    use BelongsToCompany, InheritsCompanyFromType, SoftDeletes;

    protected $attributes = [
        'buffer_minutes' => 0,
        'is_active' => true,
        'display_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'buffer_minutes' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ResourceType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(ResourceType::class, 'resource_type_id')->withoutGlobalScope('company');
    }

    /**
     * Izvajalci; prazno = vsi viri tipa.
     *
     * @return BelongsToMany<\App\Models\Resource, $this>
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class)->withoutGlobalScope('company');
    }

    /**
     * @param  Builder<Service>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}

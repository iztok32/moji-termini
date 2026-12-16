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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Vir, ki ga je mogoče rezervirati: frizer, konj, avto, hiška, soba, igrišče …
 *
 * @property int $id
 * @property int $company_id
 * @property int $resource_type_id
 * @property string $name
 * @property string|null $description
 * @property string|null $color
 * @property int $capacity
 * @property int|null $max_guests
 * @property string|null $price
 * @property int|null $user_id
 * @property list<array{label: string, value: string}>|null $properties
 * @property list<string>|null $amenities
 * @property bool $is_active
 * @property int $display_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'company_id', 'resource_type_id', 'name', 'description', 'color',
    'capacity', 'max_guests', 'price', 'user_id', 'properties', 'amenities', 'is_active', 'display_order',
])]
class Resource extends Model
{
    use BelongsToCompany, InheritsCompanyFromType, SoftDeletes;

    protected $attributes = [
        'capacity' => 1,
        'is_active' => true,
        'display_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'max_guests' => 'integer',
            'price' => 'decimal:2',
            'properties' => 'array',
            'amenities' => 'array',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withoutGlobalScope('company');
    }

    /**
     * Fotografije po vrstnem redu (prva je naslovna).
     *
     * @return HasMany<ResourcePhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ResourcePhoto::class)->withoutGlobalScope('company')->orderBy('display_order')->orderBy('id');
    }

    /**
     * @param  Builder<\App\Models\Resource>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}

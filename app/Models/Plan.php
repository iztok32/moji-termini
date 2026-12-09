<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Mesečni paket podjetja: cena, ugodnosti za cenik, moduli in omejitve. Ureja ga superadmin.
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string|null $description
 * @property int $price_monthly v centih
 * @property int|null $price_yearly v centih; null = brez letnega plačila
 * @property list<string> $features
 * @property list<string> $modules
 * @property int|null $max_members null = neomejeno
 * @property int|null $max_offers null = neomejeno
 * @property bool $is_active
 * @property bool $is_public
 * @property bool $is_featured
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'key', 'name', 'description', 'price_monthly', 'price_yearly', 'features', 'modules',
    'max_members', 'max_offers', 'is_active', 'is_public', 'is_featured', 'sort_order',
])]
class Plan extends Model
{
    protected $attributes = [
        'features' => '[]',
        'modules' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'integer',
            'price_yearly' => 'integer',
            'features' => 'array',
            'modules' => 'array',
            'max_members' => 'integer',
            'max_offers' => 'integer',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Company, $this>
     */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Paket po ključu (npr. 'basic').
     */
    public static function byKey(string $key): self
    {
        return self::query()->where('key', $key)->firstOrFail();
    }
}

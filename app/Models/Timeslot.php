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
use Illuminate\Support\Carbon;

/**
 * Ponavljajoč se termin s kapaciteto (način "timeslot").
 *
 * @property int $id
 * @property int $company_id
 * @property int $resource_type_id
 * @property string $name
 * @property string|null $description
 * @property list<int> $weekdays
 * @property string $start_time
 * @property string $end_time
 * @property CarbonImmutable|null $valid_from
 * @property CarbonImmutable|null $valid_to
 * @property int|null $capacity
 * @property string|null $price
 * @property bool $is_active
 * @property int $display_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'company_id', 'resource_type_id', 'name', 'description', 'weekdays', 'start_time', 'end_time',
    'valid_from', 'valid_to', 'capacity', 'price', 'is_active', 'display_order',
])]
class Timeslot extends Model
{
    use BelongsToCompany, InheritsCompanyFromType, SoftDeletes;

    protected $attributes = [
        'is_active' => true,
        'display_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'weekdays' => 'array',
            'valid_from' => 'date',
            'valid_to' => 'date',
            'capacity' => 'integer',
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
     * Viri na voljo v terminu; prazno = vsi viri tipa.
     *
     * @return BelongsToMany<\App\Models\Resource, $this>
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class)->withoutGlobalScope('company');
    }

    /**
     * Zaposleni, ki vodijo termin.
     *
     * @return BelongsToMany<User, $this>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * @param  Builder<Timeslot>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Ali termin poteka na ta dan (aktiven, pravi dan v tednu, znotraj veljavnosti). */
    public function occursOn(Carbon|string $date): bool
    {
        $date = Carbon::parse($date)->startOfDay();

        return $this->is_active
            && in_array($date->dayOfWeekIso, array_map('intval', $this->weekdays), true)
            && (! $this->valid_from || $this->valid_from->lte($date))
            && (! $this->valid_to || $this->valid_to->gte($date));
    }

    public function startsAtOn(Carbon|string $date): Carbon
    {
        return Carbon::parse(Carbon::parse($date)->toDateString().' '.$this->start_time);
    }

    public function endsAtOn(Carbon|string $date): Carbon
    {
        return Carbon::parse(Carbon::parse($date)->toDateString().' '.$this->end_time);
    }
}

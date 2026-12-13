<?php

namespace App\Models;

use App\Enums\BookingMode;
use App\Enums\ResourceSelection;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tip ponudbe – določa način rezervacije in pravila za vse vire tega tipa.
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $icon
 * @property string|null $color
 * @property BookingMode $booking_mode
 * @property string|null $resource_label
 * @property ResourceSelection $resource_selection
 * @property bool $allow_guests
 * @property bool $requires_approval
 * @property int $min_advance_minutes
 * @property int $max_advance_days
 * @property int|null $cancellation_hours
 * @property int $slot_interval_minutes
 * @property int|null $min_duration_minutes
 * @property int|null $max_duration_minutes
 * @property string $nightly_unit
 * @property string|null $check_in_time
 * @property string|null $check_out_time
 * @property int $min_units
 * @property int|null $max_units
 * @property int $max_quantity_per_booking
 * @property bool $is_active
 * @property int $display_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'company_id', 'name', 'slug', 'description', 'icon', 'color',
    'booking_mode', 'resource_label', 'resource_selection',
    'allow_guests', 'requires_approval',
    'min_advance_minutes', 'max_advance_days', 'cancellation_hours',
    'slot_interval_minutes', 'min_duration_minutes', 'max_duration_minutes',
    'nightly_unit', 'check_in_time', 'check_out_time', 'min_units', 'max_units',
    'max_quantity_per_booking', 'is_active', 'display_order',
])]
class ResourceType extends Model
{
    use BelongsToCompany, SoftDeletes;

    protected $attributes = [
        'icon' => 'calendar',
        'resource_selection' => 'customer',
        'allow_guests' => false,
        'requires_approval' => false,
        'min_advance_minutes' => 0,
        'max_advance_days' => 90,
        'cancellation_hours' => 24,
        'slot_interval_minutes' => 30,
        'nightly_unit' => 'night',
        'min_units' => 1,
        'max_quantity_per_booking' => 1,
        'is_active' => true,
        'display_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'booking_mode' => BookingMode::class,
            'resource_selection' => ResourceSelection::class,
            'allow_guests' => 'boolean',
            'requires_approval' => 'boolean',
            'is_active' => 'boolean',
            'min_advance_minutes' => 'integer',
            'max_advance_days' => 'integer',
            'cancellation_hours' => 'integer',
            'slot_interval_minutes' => 'integer',
            'min_duration_minutes' => 'integer',
            'max_duration_minutes' => 'integer',
            'min_units' => 'integer',
            'max_units' => 'integer',
            'max_quantity_per_booking' => 'integer',
            'display_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<\App\Models\Resource, $this>
     */
    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class)->withoutGlobalScope('company')->orderBy('display_order')->orderBy('name');
    }

    /**
     * @return HasMany<Service, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->withoutGlobalScope('company')->orderBy('display_order')->orderBy('name');
    }

    /**
     * @return HasMany<Timeslot, $this>
     */
    public function timeslots(): HasMany
    {
        return $this->hasMany(Timeslot::class)->withoutGlobalScope('company')->orderBy('display_order')->orderBy('start_time');
    }

    /**
     * @return HasMany<WorkingHour, $this>
     */
    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class)->withoutGlobalScope('company')->orderBy('weekday')->orderBy('start_time');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->withoutGlobalScope('company');
    }

    /**
     * @param  Builder<ResourceType>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('display_order')->orderBy('name');
    }

    /** Ime vira za prikaz, npr. "Konj"; privzeto splošno. */
    public function resourceLabel(): string
    {
        return $this->resource_label ?: __('Vir');
    }

    /** Pri nočitvah: obračun po dnevih (najem avta) namesto po nočeh (nastanitev). */
    public function countsDays(): bool
    {
        return $this->nightly_unit === 'day';
    }

    /** Ali ima tip prihodnje aktivne rezervacije (takrat se načina ne sme spremeniti). */
    public function hasUpcomingBookings(): bool
    {
        return Booking::withoutGlobalScopes()
            ->where('resource_type_id', $this->id)
            ->active()
            ->where('ends_at', '>=', now())
            ->exists();
    }
}

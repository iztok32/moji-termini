<?php

namespace App\Models;

use App\Authorization\CompanyContext;
use App\Enums\BookingStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\InheritsCompanyFromType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $company_id
 * @property string $reference
 * @property string $access_token
 * @property int $resource_type_id
 * @property int|null $resource_id
 * @property int|null $service_id
 * @property int|null $timeslot_id
 * @property int|null $user_id
 * @property string $customer_name
 * @property string $customer_email
 * @property string|null $customer_phone
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property CarbonImmutable $blocks_until
 * @property int $quantity
 * @property BookingStatus $status
 * @property string|null $total_price
 * @property string|null $notes
 * @property string|null $internal_notes
 * @property int|null $created_by_user_id
 * @property CarbonImmutable|null $confirmed_at
 * @property CarbonImmutable|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ResourceType|null $type
 * @property-read \App\Models\Resource|null $resource
 * @property-read Service|null $service
 * @property-read Timeslot|null $timeslot
 * @property-read User|null $user
 * @property-read User|null $createdBy
 */
#[Fillable([
    'company_id', 'reference', 'access_token',
    'resource_type_id', 'resource_id', 'service_id', 'timeslot_id',
    'user_id', 'customer_name', 'customer_email', 'customer_phone',
    'starts_at', 'ends_at', 'blocks_until', 'quantity',
    'status', 'total_price', 'notes', 'internal_notes',
    'created_by_user_id', 'confirmed_at', 'cancelled_at', 'cancellation_reason',
])]
#[Hidden(['access_token'])]
class Booking extends Model
{
    use BelongsToCompany, InheritsCompanyFromType;

    protected $attributes = [
        'quantity' => 1,
        'status' => 'confirmed',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'blocks_until' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'quantity' => 'integer',
            'total_price' => 'decimal:2',
            'status' => BookingStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            $booking->reference ??= self::generateReference();
            $booking->access_token ??= Str::random(48);
            $booking->blocks_until ??= $booking->ends_at;
        });
    }

    /** Kratka berljiva oznaka brez zamenljivih znakov (0/O, 1/I). */
    public static function generateReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $reference = 'R';
            for ($i = 0; $i < 7; $i++) {
                $reference .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::withoutGlobalScopes()->where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * @return BelongsTo<ResourceType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(ResourceType::class, 'resource_type_id')->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<\App\Models\Resource, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<Timeslot, $this>
     */
    public function timeslot(): BelongsTo
    {
        return $this->belongsTo(Timeslot::class)->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Zgodovina sprememb (najnovejše zadnje).
     *
     * @return HasMany<BookingEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class)->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordEvent(string $event, ?User $actor = null, array $data = []): BookingEvent
    {
        return $this->events()->create([
            'user_id' => $actor?->id,
            'event' => $event,
            'data' => $data ?: null,
        ]);
    }

    /**
     * Rezervacije, ki zasedajo vir (čakajoče in potrjene).
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::ACTIVE);
    }

    /**
     * Rezervacije, ki se prekrivajo z intervalom [from, to) – upošteva čas za pripravo.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeOverlapping(Builder $query, Carbon $from, Carbon $to): void
    {
        $query->where('starts_at', '<', $to)->where('blocks_until', '>', $from);
    }

    /**
     * Rezervacije, ki jih član osebja sme videti: z bookings.view_all vse, z bookings.view samo
     * svoje (njegov vir, termin, ki ga vodi, ali rezervacija, ki jo je vnesel).
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeVisibleTo(Builder $query, CompanyContext $context): void
    {
        if ($context->allows('bookings.view_all')) {
            return;
        }

        if (! $context->allows('bookings.view')) {
            $query->whereRaw('1 = 0');

            return;
        }

        $userId = $context->user->id;

        $query->where(fn (Builder $q) => $q
            ->whereHas('resource', fn (Builder $r) => $r->where('user_id', $userId))
            ->orWhereHas('timeslot.staff', fn (Builder $s) => $s->where('users.id', $userId))
            ->orWhere('created_by_user_id', $userId));
    }

    public function isVisibleTo(CompanyContext $context): bool
    {
        return static::query()->visibleTo($context)->whereKey($this->id)->exists();
    }

    /** Povezava, s katero stranka (tudi gost) vidi in odpove rezervacijo. */
    public function manageUrl(): string
    {
        return route('bookings.manage', ['reference' => $this->reference, 'token' => $this->access_token]);
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    /** Opis za seznam in e-pošto, npr. "Frizerski salon · Striženje · Maja". */
    public function title(): string
    {
        return collect([
            $this->type?->name,
            $this->service->name ?? $this->timeslot->name ?? null,
            $this->resource?->name,
        ])->filter()->implode(' · ');
    }
}

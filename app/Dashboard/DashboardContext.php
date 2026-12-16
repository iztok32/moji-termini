<?php

namespace App\Dashboard;

use App\Authorization\CompanyContext;
use App\Enums\BookingMode;
use App\Models\Booking;
use App\Models\Company;
use App\Models\ResourceType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Podatki, ki jih potrebujejo vsi gradniki nadzorne plošče: podjetje, pravice uporabnika,
 * aktivni tipi ponudbe in "danes" (lokalni čas podjetja).
 */
final class DashboardContext
{
    /** @var Collection<int, ResourceType>|null */
    private ?Collection $types = null;

    public readonly CarbonImmutable $today;

    public readonly CarbonImmutable $now;

    public function __construct(
        public readonly CompanyContext $actor,
        public readonly Company $company,
    ) {
        $this->now = CarbonImmutable::now();
        $this->today = $this->now->startOfDay();
    }

    public function allows(string $permission): bool
    {
        return $this->actor->allows($permission);
    }

    /** Vidi vse rezervacije podjetja (in s tem prihodke, zasedenost vseh virov). */
    public function seesAll(): bool
    {
        return $this->actor->allows('bookings.view_all');
    }

    /**
     * Aktivni tipi ponudbe podjetja.
     *
     * @return Collection<int, ResourceType>
     */
    public function types(): Collection
    {
        return $this->types ??= ResourceType::query()->where('is_active', true)->ordered()->get();
    }

    /**
     * @return Collection<int, ResourceType>
     */
    public function typesOf(BookingMode $mode): Collection
    {
        return $this->types()->filter(fn (ResourceType $t) => $t->booking_mode === $mode)->values();
    }

    public function hasMode(BookingMode $mode): bool
    {
        return $this->typesOf($mode)->isNotEmpty();
    }

    /**
     * Rezervacije, ki jih uporabnik sme videti.
     *
     * @return Builder<Booking>
     */
    public function bookings(): Builder
    {
        return Booking::query()->visibleTo($this->actor);
    }
}

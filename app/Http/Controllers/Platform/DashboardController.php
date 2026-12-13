<?php

namespace App\Http\Controllers\Platform;

use App\Enums\BookingStatus;
use App\Enums\RoleType;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pregled platforme za superadmina: ključne številke, gibanje zadnjih 30 dni,
 * paketi, najbolj dejavna podjetja, stvari, ki potrebujejo pozornost, in zadnji dogodki.
 */
class DashboardController extends Controller
{
    private const DAYS = 30;

    public function __invoke(): Response
    {
        $today = CarbonImmutable::today();
        $from = $today->subDays(self::DAYS - 1);
        $previousFrom = $from->subDays(self::DAYS);

        return Inertia::render('platform/dashboard', [
            'stats' => $this->stats($from, $previousFrom),
            'daily' => $this->daily($from, $today),
            'plans' => $this->plans(),
            'topCompanies' => $this->topCompanies($from),
            'attention' => $this->attention(),
            'recent' => AuditLog::query()
                ->with('company:id,name')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(8)
                ->get()
                ->map(fn (AuditLog $log) => [
                    'id' => $log->id,
                    'description' => $log->description,
                    'user_name' => $log->user_name,
                    'company' => $log->company ? ['id' => $log->company->id, 'name' => $log->company->name] : null,
                    'created_at' => $log->created_at->format('Y-m-d\TH:i'),
                ]),
        ]);
    }

    /**
     * Številke za ploščice (z vrednostjo za prejšnje enako dolgo obdobje, kjer je primerjava smiselna).
     *
     * @return array<string, int>
     */
    private function stats(CarbonImmutable $from, CarbonImmutable $previousFrom): array
    {
        $bookings = Booking::withoutGlobalScopes();

        return [
            'companies' => Company::count(),
            'companies_active' => Company::where('is_active', true)->count(),
            'companies_new' => Company::where('created_at', '>=', $from)->count(),
            'users' => User::count(),
            'users_new' => User::where('created_at', '>=', $from)->count(),
            'users_new_previous' => User::where('created_at', '>=', $previousFrom)->where('created_at', '<', $from)->count(),
            'users_unverified' => User::whereNull('email_verified_at')->count(),
            'bookings_new' => (clone $bookings)->where('created_at', '>=', $from)->count(),
            'bookings_new_previous' => (clone $bookings)->where('created_at', '>=', $previousFrom)->where('created_at', '<', $from)->count(),
            'bookings_upcoming' => (clone $bookings)->active()->where('starts_at', '>=', now())->count(),
            'bookings_pending' => (clone $bookings)->where('status', BookingStatus::Pending->value)->where('starts_at', '>=', now())->count(),
            // ocena mesečnega prihodka: mesečna cena paketa aktivnih podjetij (v centih)
            'mrr' => (int) Company::query()
                ->where('companies.is_active', true)
                ->join('plans', 'plans.id', '=', 'companies.plan_id')
                ->sum('plans.price_monthly'),
        ];
    }

    /**
     * Nove rezervacije in registracije po dnevih (vsi dnevi obdobja, tudi prazni).
     *
     * @return list<array{date: string, bookings: int, users: int}>
     */
    private function daily(CarbonImmutable $from, CarbonImmutable $today): array
    {
        $count = fn (Builder $query) => $query
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $bookings = $count(Booking::withoutGlobalScopes());
        $users = $count(User::query());

        $days = [];
        for ($day = $from; $day->lte($today); $day = $day->addDay()) {
            $key = $day->toDateString();
            $days[] = ['date' => $key, 'bookings' => (int) ($bookings[$key] ?? 0), 'users' => (int) ($users[$key] ?? 0)];
        }

        return $days;
    }

    /**
     * Aktivna podjetja po paketih in mesečni prihodek paketa.
     *
     * @return list<array{key: string, name: string, companies: int, mrr: int}>
     */
    private function plans(): array
    {
        return array_values(Plan::query()
            ->ordered()
            ->withCount(['companies' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->filter(fn (Plan $plan) => $plan->is_active || $plan->getAttribute('companies_count') > 0)
            ->map(fn (Plan $plan) => [
                'key' => $plan->key,
                'name' => $plan->name,
                'companies' => (int) $plan->getAttribute('companies_count'),
                'mrr' => (int) $plan->getAttribute('companies_count') * $plan->price_monthly,
            ])
            ->all());
    }

    /**
     * Podjetja z največ novimi rezervacijami v obdobju.
     *
     * @return list<array{id: int, name: string, bookings: int}>
     */
    private function topCompanies(CarbonImmutable $from): array
    {
        return array_values(Company::query()
            ->withCount(['bookings' => fn ($q) => $q->where('created_at', '>=', $from)])
            ->orderByDesc('bookings_count')
            ->orderBy('name')
            ->limit(6)
            ->get()
            ->filter(fn (Company $c) => $c->getAttribute('bookings_count') > 0)
            ->map(fn (Company $c) => ['id' => $c->id, 'name' => $c->name, 'bookings' => (int) $c->getAttribute('bookings_count')])
            ->all());
    }

    /**
     * Aktivna podjetja brez lastnika ali brez aktivne ponudbe ter potekla odprta vabila.
     *
     * @return array<string, mixed>
     */
    private function attention(): array
    {
        $ownerRoles = Role::withoutGlobalScopes()->where('type', RoleType::Owner->value)->select('id');
        $active = fn () => Company::query()->where('is_active', true)->orderBy('name');

        $withoutOwner = $active()->whereDoesntHave('members', fn ($q) => $q
            ->where('company_user.is_active', true)
            ->whereIn('company_user.role_id', $ownerRoles));
        $withoutOffers = $active()->whereDoesntHave('resourceTypes', fn ($q) => $q->where('is_active', true));

        return [
            'without_owner' => ['count' => (clone $withoutOwner)->count(), 'items' => $this->companyRefs($withoutOwner)],
            'without_offers' => ['count' => (clone $withoutOffers)->count(), 'items' => $this->companyRefs($withoutOffers)],
            'expired_invitations' => Invitation::withoutGlobalScopes()->pending()->where('expires_at', '<', now())->count(),
        ];
    }

    /**
     * Prvih nekaj podjetij iz poizvedbe (id, ime).
     *
     * @param  Builder<Company>  $query
     * @return list<array{id: int, name: string}>
     */
    private function companyRefs(Builder $query): array
    {
        return array_values($query->limit(5)->get(['id', 'name'])
            ->map(fn (Company $c) => ['id' => $c->id, 'name' => $c->name])
            ->all());
    }
}

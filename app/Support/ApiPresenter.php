<?php

namespace App\Support;

use App\Authorization\CompanyContextResolver;
use App\Models\Booking;
use App\Models\Company;
use App\Models\User;

/**
 * Podatki za API mobilne aplikacije (uporabnik, podjetja); rezervacije gredo prek BookingPresenter.
 */
class ApiPresenter
{
    /**
     * Prijavljen uporabnik z aktivnim podjetjem in pravicami v njem.
     *
     * @return array<string, mixed>
     */
    public static function user(User $user): array
    {
        $contexts = app(CompanyContextResolver::class);
        $context = $contexts->for($user);
        $company = $context->company;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->hasVerifiedEmail(),
            'locale' => $user->locale,
            'is_superadmin' => (bool) $user->is_superadmin,
            'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
            'company' => $company ? self::company($company) + [
                'role' => $context->role()?->name,
                'permissions' => $context->permissions(),
            ] : null,
            'companies' => $contexts->accessibleCompanies($user)->map(fn (Company $c) => self::company($c))->values(),
        ];
    }

    /**
     * @return array{id: int, name: string, slug: string}
     */
    public static function company(Company $company): array
    {
        return ['id' => $company->id, 'name' => $company->name, 'slug' => $company->slug];
    }

    /**
     * Rezervacija s podjetjem (za stranko, ki rezervira pri več podjetjih).
     *
     * @return array<string, mixed>
     */
    public static function customerBooking(Booking $booking): array
    {
        $booking->loadMissing('company:id,name,slug');

        return BookingPresenter::booking($booking) + [
            'company' => $booking->company ? self::company($booking->company) : null,
        ];
    }
}

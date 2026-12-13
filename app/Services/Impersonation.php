<?php

namespace App\Services;

use App\Authorization\CompanyContextResolver;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Prevzem pogleda: superadmin se začasno prijavi kot drug uporabnik, da vidi aplikacijo tako kot on.
 *
 * Seja hrani ID superadmina; vse, kar se med prevzemom zapiše v dnevnik, ima ob uporabniku še ime
 * superadmina. Občutljiva dejanja računa (geslo, 2FA, passkeys, brisanje) med prevzemom niso dovoljena.
 */
final class Impersonation
{
    public const SESSION_KEY = 'impersonator_id';

    /** Prejšnje aktivno podjetje uporabnika, ki se ob koncu prevzema povrne */
    private const RESTORE_KEY = 'impersonation_restore_company';

    /** Stran administracije, s katere je superadmin prevzel pogled (tja se vrne) */
    private const RETURN_KEY = 'impersonation_return_url';

    /**
     * Poti, ki med prevzemom niso dovoljene (spreminjajo varnost ali obstoj računa).
     *
     * @var list<string>
     */
    public const BLOCKED_ROUTES = [
        'profile.update',
        'profile.destroy',
        'security.edit',
        'user-password.update',
        'password.confirm',
        'password.confirm.store',
        'passkey.*',
        'two-factor.*',
        'social.*',
    ];

    public static function canImpersonate(User $admin, User $target): bool
    {
        return $admin->is_superadmin
            && ! self::active()
            && $admin->id !== $target->id
            && ! $target->is_superadmin;
    }

    /**
     * Začne prevzem; s podanim podjetjem se uporabnikov pogled odpre v njem (če je tam aktiven član).
     */
    public static function start(User $admin, User $target, ?Company $company = null): void
    {
        if (! self::canImpersonate($admin, $target)) {
            throw new LogicException('Prevzem pogleda tega uporabnika ni dovoljen.');
        }

        $contexts = app(CompanyContextResolver::class);

        if ($company !== null && ! $contexts->canEnter($target, $company)) {
            $company = null;
        }

        // Prevzem v podjetju je viden tudi v dnevniku tega podjetja
        Audit::record('superadmin.impersonation_started', $company,
            __(':admin je prevzel pogled uporabnika :name (:email).', [
                'admin' => $admin->name, 'name' => $target->name, 'email' => $target->email,
            ]), $target, actor: $admin);

        $returnUrl = url()->previous();

        // Seja ostane ista (ID se zamenja), zato ključ superadmina preživi prijavo
        Auth::guard('web')->login($target);
        request()->session()->put(self::SESSION_KEY, $admin->id);
        request()->session()->put(self::RETURN_KEY, $returnUrl);

        if ($company !== null && $target->current_company_id !== $company->id) {
            request()->session()->put(self::RESTORE_KEY, ['user_id' => $target->id, 'company_id' => $target->current_company_id]);
            $target->forceFill(['current_company_id' => $company->id])->saveQuietly();
        }

        $contexts->forget($admin);
        $contexts->forget($target);
    }

    /**
     * Konča prevzem in vrne superadmina (null, če prevzem ni aktiven ali superadmina ni več).
     */
    public static function stop(): ?User
    {
        $admin = self::impersonator();
        $target = Auth::user();
        $restore = request()->session()->pull(self::RESTORE_KEY);
        request()->session()->forget(self::SESSION_KEY);

        // Uporabniku se povrne aktivno podjetje, ki ga je imel pred prevzemom
        if (is_array($restore) && $target instanceof User && $target->id === $restore['user_id']) {
            $target->forceFill(['current_company_id' => $restore['company_id']])->saveQuietly();
        }

        if ($admin === null) {
            return null;
        }

        Auth::guard('web')->login($admin);

        if ($target instanceof User) {
            app(CompanyContextResolver::class)->forget($target);

            Audit::record('superadmin.impersonation_ended', null,
                __(':admin je končal prevzem pogleda uporabnika :name (:email).', [
                    'admin' => $admin->name, 'name' => $target->name, 'email' => $target->email,
                ]), $target, actor: $admin);
        }

        return $admin;
    }

    /**
     * Kam se superadmin vrne po koncu prevzema: na stran platforme, s katere je prevzel pogled.
     */
    public static function pullReturnUrl(): string
    {
        $url = request()->session()->pull(self::RETURN_KEY);
        $platform = route('platform.dashboard');

        return is_string($url) && str_starts_with($url, $platform) ? $url : route('platform.users.index');
    }

    public static function active(): bool
    {
        return request()->hasSession() && request()->session()->has(self::SESSION_KEY);
    }

    /**
     * Superadmin, ki je prevzel pogled (samo, če je še vedno superadmin).
     */
    public static function impersonator(): ?User
    {
        if (! self::active()) {
            return null;
        }

        $admin = User::find(request()->session()->get(self::SESSION_KEY));

        return $admin instanceof User && $admin->is_superadmin ? $admin : null;
    }
}

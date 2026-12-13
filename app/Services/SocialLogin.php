<?php

namespace App\Services;

use App\Http\Middleware\SetLocale;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\SocialProviders;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as ProviderUser;
use RuntimeException;

/**
 * Prijava in registracija z enotnim računom (Google, Facebook).
 *
 * - Že povezan račun prijavi svojega uporabnika.
 * - Sicer se poveže z obstoječim uporabnikom z istim e-naslovom (ponudnik ga je potrdil)
 *   ali pa se ustvari nov uporabnik s potrjenim e-naslovom in naključnim geslom
 *   (geslo si lahko kasneje nastavi s pozabljenim geslom).
 */
final class SocialLogin
{
    /**
     * @throws RuntimeException s sporočilom za uporabnika
     */
    public function resolve(string $provider, ProviderUser $social): User
    {
        $account = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_id', (string) $social->getId())
            ->first();

        if ($account !== null) {
            $this->touch($account, $social);

            return $account->user;
        }

        $email = $this->verifiedEmail($provider, $social);

        return DB::transaction(function () use ($provider, $social, $email) {
            $user = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->first();

            if ($user === null) {
                $user = User::create([
                    'name' => trim((string) $social->getName()) ?: Str::before($email, '@'),
                    'email' => $email,
                    'password' => Str::password(40),
                ]);
                $user->forceFill([
                    'email_verified_at' => now(),
                    'locale' => SetLocale::supported(app()->getLocale()),
                ])->save();

                event(new Registered($user));
            } elseif ($user->email_verified_at === null) {
                // Ponudnik je e-naslov potrdil
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $this->link($user, $provider, $social);

            return $user;
        });
    }

    /**
     * Poveže račun ponudnika s prijavljenim uporabnikom (iz nastavitev profila).
     *
     * @throws RuntimeException če je račun že povezan z drugim uporabnikom
     */
    public function connect(User $user, string $provider, ProviderUser $social): void
    {
        $owner = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_id', (string) $social->getId())
            ->value('user_id');

        if ($owner !== null && $owner !== $user->id) {
            throw new RuntimeException(__('Ta račun :provider je že povezan z drugim uporabnikom.', [
                'provider' => SocialProviders::label($provider),
            ]));
        }

        $this->link($user, $provider, $social);
    }

    private function link(User $user, string $provider, ProviderUser $social): void
    {
        $account = SocialAccount::query()->firstOrNew(['user_id' => $user->id, 'provider' => $provider]);
        $account->user_id = $user->id;
        $account->provider_id = (string) $social->getId();
        $this->touch($account, $social);
    }

    private function touch(SocialAccount $account, ProviderUser $social): void
    {
        $account->fill([
            'email' => $social->getEmail(),
            'avatar' => $social->getAvatar(),
            'last_used_at' => now(),
        ])->save();
    }

    /**
     * E-naslov, ki ga je ponudnik potrdil (Google to izrecno sporoči, Facebook vrača samo potrjene).
     */
    private function verifiedEmail(string $provider, ProviderUser $social): string
    {
        $email = trim((string) $social->getEmail());
        $raw = method_exists($social, 'getRaw') ? $social->getRaw() : [];

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(__(':provider ni posredoval e-naslova. Dovolite dostop do e-naslova ali se registrirajte z e-pošto.', [
                'provider' => SocialProviders::label($provider),
            ]));
        }

        if ($provider === 'google' && ($raw['email_verified'] ?? true) === false) {
            throw new RuntimeException(__('E-naslov pri ponudniku :provider ni potrjen.', [
                'provider' => SocialProviders::label($provider),
            ]));
        }

        return $email;
    }
}

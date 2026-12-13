<?php

namespace App\Support;

/**
 * Ponudniki prijave z enotnim računom. Na voljo je ponudnik, ki ima v .env vpisan ID in skrivnost
 * (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET …); ostali se v vmesniku ne prikažejo.
 */
final class SocialProviders
{
    /** Podprti ponudniki (Socialite gonilniki) in ime za prikaz */
    public const ALL = [
        'google' => 'Google',
        'facebook' => 'Facebook',
    ];

    /**
     * @return list<string>
     */
    public static function enabled(): array
    {
        return array_values(array_filter(
            array_keys(self::ALL),
            fn (string $provider) => filled(config("services.{$provider}.client_id"))
                && filled(config("services.{$provider}.client_secret")),
        ));
    }

    public static function isEnabled(string $provider): bool
    {
        return in_array($provider, self::enabled(), true);
    }

    public static function label(string $provider): string
    {
        return self::ALL[$provider] ?? $provider;
    }
}

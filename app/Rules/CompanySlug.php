<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Route;

/**
 * Slug podjetja je del naslova (/slug ali slug.moji-termini.si): male črke, številke in vezaji,
 * ne sme sovpadati s potmi aplikacije ali rezerviranimi poddomenami.
 */
class CompanySlug implements ValidationRule
{
    /** Rezervirana imena poleg prvih delov vseh poti aplikacije */
    public const RESERVED = [
        'admin', 'api', 'app', 'assets', 'build', 'company', 'help', 'mail', 'platform', 'pomoc',
        'smtp', 'static', 'storage', 'support', 'www',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)) {
            $fail(__('Naslov sme vsebovati samo male črke brez šumnikov, številke in vezaje.'));

            return;
        }

        if (strlen($value) < 3 || strlen($value) > 63) {
            $fail(__('Naslov mora imeti od 3 do 63 znakov.'));

            return;
        }

        if (in_array($value, self::reserved(), true)) {
            $fail(__('Ta naslov je rezerviran.'));
        }
    }

    /**
     * @return list<string>
     */
    public static function reserved(): array
    {
        $segments = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $first = explode('/', $route->uri())[0];

            if ($first !== '' && ! str_starts_with($first, '{')) {
                $segments[] = $first;
            }
        }

        return array_values(array_unique([...self::RESERVED, ...$segments]));
    }
}

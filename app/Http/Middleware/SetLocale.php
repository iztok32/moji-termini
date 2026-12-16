<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Jezik vmesnika: izbira uporabnika, nato seja, nato jezik brskalnika, sicer privzeti (sl).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $locale = self::supported($user instanceof User ? $user->locale : null)
            ?? ($request->hasSession() ? self::supported($request->session()->get('locale')) : null)
            ?? self::supported($request->getPreferredLanguage(self::locales()));

        if ($locale !== null) {
            App::setLocale($locale);
        }

        return $next($request);
    }

    /**
     * Podprti jeziki (ključi iz config/app.php).
     *
     * @return list<string>
     */
    public static function locales(): array
    {
        return array_map(strval(...), array_keys(config('app.locales')));
    }

    /**
     * Jezik, če je podprt, sicer null.
     */
    public static function supported(mixed $locale): ?string
    {
        return is_string($locale) && in_array($locale, self::locales(), true) ? $locale : null;
    }
}

<?php

use App\Http\Middleware\EnsureCompanySelected;
use App\Http\Middleware\EnsureSuperadmin;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RestrictImpersonation;
use App\Http\Middleware\SetLocale;
use App\Services\Booking\BookingException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Za reverse proxyjem (Traefik v Dokployu) — vsebnik ni neposredno dosegljiv,
        // zato zaupamo X-Forwarded-* glavam (HTTPS, gostitelj) za pravilne URL-je.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'company' => EnsureCompanySelected::class,
            'superadmin' => EnsureSuperadmin::class,
        ]);

        $middleware->encryptCookies(except: ['appearance', 'color_theme', 'sidebar_state']);

        // API za mobilno aplikacijo: jezik iz glave Accept-Language ali nastavitve uporabnika
        $middleware->api(append: [SetLocale::class]);

        $middleware->web(append: [
            RestrictImpersonation::class,
            SetLocale::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kršitev pravila rezervacije se prikaže kot napaka validacije pri polju
        $exceptions->map(BookingException::class, fn (BookingException $e) => $e->toValidationException());

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

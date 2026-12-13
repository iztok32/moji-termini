<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    /**
     * Svetli/temni način in barvna tema iz piškotkov, da ju predloga nastavi že pred izrisom.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $colorTheme = $request->cookie('color_theme');

        View::share('appearance', $request->cookie('appearance') ?? 'system');
        View::share('colorTheme', is_string($colorTheme) && in_array($colorTheme, config('app.color_themes'), true) ? $colorTheme : null);

        return $next($request);
    }
}

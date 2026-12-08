<?php

namespace Tests\Feature\Authorization;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteAuthorizationTest extends TestCase
{
    /**
     * Vsaka pot podjetja mora imeti pravico (->can) – razen tistih, ki avtorizirajo s politiko
     * v kontrolerju in so naštete tukaj.
     */
    private const AUTHORIZED_IN_CONTROLLER = [];

    public function test_every_company_route_checks_a_permission(): void
    {
        $missing = [];

        foreach (Route::getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();

            if (! in_array('company', $middleware, true) || in_array($route->getName(), self::AUTHORIZED_IN_CONTROLLER, true)) {
                continue;
            }

            if (! collect($middleware)->contains(fn ($m) => is_string($m) && str_starts_with($m, 'can:'))) {
                $missing[] = $route->getName() ?? $route->uri();
            }
        }

        $this->assertSame([], $missing, 'Poti podjetja brez ->can(): '.implode(', ', $missing));
    }
}

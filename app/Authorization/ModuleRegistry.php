<?php

namespace App\Authorization;

use App\Models\Plan;
use Illuminate\Support\Str;

/**
 * Branje registra modulov in pravic iz config/modules.php.
 *
 * @phpstan-type NavDefinition array{route: string, icon: string, order: int}
 * @phpstan-type ModuleDefinition array{label: string, actions: list<string>, nav?: NavDefinition}
 */
final class ModuleRegistry
{
    /**
     * @return array<string, ModuleDefinition>
     */
    public static function modules(): array
    {
        /** @var array<string, ModuleDefinition> */
        return config('modules.modules', []);
    }

    /**
     * @return ModuleDefinition|null
     */
    public static function module(string $key): ?array
    {
        return self::modules()[$key] ?? null;
    }

    /**
     * Vse pravice v registru.
     *
     * @return list<string>
     */
    public static function permissions(): array
    {
        return self::permissionsForModules(array_keys(self::modules()));
    }

    /**
     * Pravice podanih modulov (neznani moduli se preskočijo).
     *
     * @param  list<string>  $modules
     * @return list<string>
     */
    public static function permissionsForModules(array $modules): array
    {
        $permissions = [];

        foreach ($modules as $key) {
            foreach (self::module($key)['actions'] ?? [] as $action) {
                $permissions[] = "{$key}.{$action}";
            }
        }

        return $permissions;
    }

    public static function exists(string $permission): bool
    {
        [$module, $action] = array_pad(explode('.', $permission, 2), 2, '');

        return in_array($action, self::module($module)['actions'] ?? [], true);
    }

    /**
     * Ali je niz po obliki pravica modula ("modul.akcija") in ne ime sposobnosti politike ("update").
     */
    public static function looksLikePermission(string $ability): bool
    {
        return (bool) preg_match('/^[a-z_]+\.[a-z_]+$/', $ability);
    }

    public static function actionLabel(string $action): string
    {
        $label = config("modules.action_labels.{$action}");

        return is_string($label) ? __($label) : $action;
    }

    public static function moduleOf(string $permission): string
    {
        return Str::before($permission, '.');
    }

    /**
     * Moduli, ki jih vsebuje paket (v vrstnem redu registra; neznani moduli se preskočijo).
     *
     * @return list<string>
     */
    public static function modulesForPlan(Plan $plan): array
    {
        return array_values(array_intersect(array_keys(self::modules()), $plan->modules));
    }
}

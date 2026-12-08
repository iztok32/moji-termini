<?php

namespace App\Authorization;

use App\Enums\RoleType;

/**
 * Vloge, ki jih dobi vsako novo podjetje.
 */
final class RoleTemplates
{
    public const OWNER = 'Lastnik';

    public const MANAGER = 'Upravitelj';

    public const STAFF = 'Zaposleni';

    /**
     * @return list<array{name: string, type: RoleType, description: string, permissions: list<string>}>
     */
    public static function all(): array
    {
        return [
            [
                'name' => self::OWNER,
                'type' => RoleType::Owner,
                'description' => 'Vse pravice; vloge ni mogoče urejati.',
                // Lastnikove pravice se izračunajo iz modulov podjetja, ne shranjujejo se
                'permissions' => [],
            ],
            [
                'name' => self::MANAGER,
                'type' => RoleType::System,
                'description' => 'Vodi poslovanje; brez paketa, plačil in urejanja vlog.',
                'permissions' => self::managerPermissions(),
            ],
            [
                'name' => self::STAFF,
                'type' => RoleType::System,
                'description' => 'Ureja svoje rezervacije in vidi stranke.',
                'permissions' => self::staffPermissions(),
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function managerPermissions(): array
    {
        return array_values(array_filter(
            ModuleRegistry::permissions(),
            fn (string $permission) => ModuleRegistry::moduleOf($permission) !== 'billing'
                && $permission !== 'roles.manage',
        ));
    }

    /**
     * @return list<string>
     */
    public static function staffPermissions(): array
    {
        return [
            'bookings.view',
            'bookings.create',
            'bookings.edit',
            'customers.view',
            'services.view',
            'schedule.view',
        ];
    }
}

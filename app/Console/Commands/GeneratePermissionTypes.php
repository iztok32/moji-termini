<?php

namespace App\Console\Commands;

use App\Authorization\ModuleRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('permissions:types')]
#[Description('Iz registra modulov ustvari TypeScript tip Permission (resources/js/types/permissions.ts)')]
class GeneratePermissionTypes extends Command
{
    public const PATH = 'resources/js/types/permissions.ts';

    public function handle(): int
    {
        file_put_contents(base_path(self::PATH), self::contents());

        $this->components->info('Zapisano: '.self::PATH);

        return self::SUCCESS;
    }

    public static function contents(): string
    {
        $union = implode("\n", array_map(
            fn (string $permission) => "    | '{$permission}'",
            ModuleRegistry::permissions(),
        ));

        return <<<TS
            // Ustvarjeno z `php artisan permissions:types` iz config/modules.php – ne urejaj ročno.

            export type Permission =
            {$union};

            TS;
    }
}

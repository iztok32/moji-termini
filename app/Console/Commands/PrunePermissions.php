<?php

namespace App\Console\Commands;

use App\Authorization\ModuleRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('permissions:prune {--dry-run : Samo izpiši, ne briši}')]
#[Description('Iz vlog odstrani pravice, ki jih ni več v registru modulov')]
class PrunePermissions extends Command
{
    public function handle(): int
    {
        $query = DB::table('role_permission')->whereNotIn('permission', ModuleRegistry::permissions());

        /** @var list<string> $unknown */
        $unknown = (clone $query)->distinct()->orderBy('permission')->pluck('permission')->all();

        if ($unknown === []) {
            $this->components->info('Vse pravice vlog so v registru.');

            return self::SUCCESS;
        }

        $this->components->bulletList($unknown);

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $deleted = $query->delete();
        $this->components->info("Odstranjenih dodelitev: {$deleted}");

        return self::SUCCESS;
    }
}

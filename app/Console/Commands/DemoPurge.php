<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:purge {--force : Brez potrditve}')]
#[Description('Odstrani demo podatke (podjetja in uporabnike @demo.test); ostali podatki ostanejo')]
class DemoPurge extends Command
{
    public function handle(DemoSeeder $seeder): int
    {
        if (! $seeder->exists()) {
            $this->components->info('Demo podatkov ni.');

            return self::SUCCESS;
        }

        if (app()->isProduction() && ! $this->option('force')
            && ! $this->confirm('Odstranim demo podatke iz PRODUKCIJSKE baze?')) {
            return self::FAILURE;
        }

        $seeder->setCommand($this)->purge();
        $this->components->info('Demo podatki so odstranjeni.');

        return self::SUCCESS;
    }
}

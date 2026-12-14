<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:seed {--password= : Geslo vseh demo računov (@demo.test)} {--force : Brez potrditve}')]
#[Description('Naloži demo podatke (podjetja, uporabnike, rezervacije) za uporabniško testiranje')]
class DemoSeed extends Command
{
    /** Najkrajše geslo demo računov v produkciji. */
    private const int MIN_PRODUCTION_PASSWORD = 12;

    public function handle(DemoSeeder $seeder): int
    {
        $password = (string) ($this->option('password') ?: '');

        if ($password === '' && $this->input->isInteractive()) {
            $password = (string) $this->secret('Geslo za demo račune');
        }

        if ($password === '') {
            if (app()->isProduction()) {
                $this->components->error('V produkciji je geslo obvezno (--password=…).');

                return self::FAILURE;
            }

            $password = 'password';
        }

        if (app()->isProduction() && mb_strlen($password) < self::MIN_PRODUCTION_PASSWORD) {
            $this->components->error('Geslo mora imeti vsaj '.self::MIN_PRODUCTION_PASSWORD.' znakov.');

            return self::FAILURE;
        }

        if ($seeder->exists()) {
            $this->components->warn('Demo podatki že obstajajo in bodo nadomeščeni.');
        }

        if (app()->isProduction() && ! $this->option('force')
            && ! $this->confirm('Naložim demo podatke v PRODUKCIJSKO bazo?')) {
            return self::FAILURE;
        }

        $seeder->setContainer($this->laravel)->setCommand($this)->withPassword($password)->__invoke();

        return self::SUCCESS;
    }
}

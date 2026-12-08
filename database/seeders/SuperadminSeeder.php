<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Superadmin iz .env (SUPERADMIN_EMAIL, SUPERADMIN_PASSWORD – geslo ali bcrypt hash), da
 * pravi e-naslov in geslo nista v gitu. Brez nastavitev testni superadmin@moji-termini.test.
 * Geslo obstoječega superadmina se spremeni samo, če je SUPERADMIN_PASSWORD nastavljen.
 *
 * V produkciji: php artisan db:seed --class=SuperadminSeeder --force (brez testnih podatkov).
 */
class SuperadminSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $email = config()->string('app.superadmin.email', '') ?: 'superadmin@moji-termini.test';
        $password = config('app.superadmin.password');

        $user = User::query()->firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => $user->name ?? 'Superadmin',
            'email_verified_at' => $user->email_verified_at ?? now(),
            'is_superadmin' => true,
        ]);

        // Cast "hashed" že zgoščenega gesla ne zgosti ponovno
        if (is_string($password) && $password !== '') {
            $user->password = $password;
        } elseif (! $user->exists) {
            $user->password = 'password';
        }

        $user->save();
    }
}

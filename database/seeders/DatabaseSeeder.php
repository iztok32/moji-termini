<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Testni superadmin (geslo: password); ponovni zagon seederja ga ne podvoji
        User::query()->firstOrNew(['email' => 'superadmin@moji-termini.test'])
            ->forceFill([
                'name' => 'Superadmin',
                'password' => 'password',
                'email_verified_at' => now(),
                'is_superadmin' => true,
            ])
            ->save();

        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password'],
        )->forceFill(['email_verified_at' => now()])->save();
    }
}

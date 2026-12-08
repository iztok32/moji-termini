<?php

namespace Database\Seeders;

use App\Actions\Companies\AddMember;
use App\Actions\Companies\CreateCompany;
use App\Authorization\RoleTemplates;
use App\Enums\Plan;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Testni podatki (vsa gesla: password). Ponovni zagon ničesar ne podvoji.
     */
    public function run(CreateCompany $createCompany, AddMember $addMember): void
    {
        $this->user('superadmin@moji-termini.test', 'Superadmin', superadmin: true);

        $owner = $this->user('test@example.com', 'Test User');
        $manager = $this->user('upravitelj@example.com', 'Uršula Upravitelj');
        $staff = $this->user('zaposleni@example.com', 'Zala Zaposlena');

        // Salon: lastnik, upravitelj, zaposlena
        $salon = Company::where('slug', 'salon-demo')->first()
            ?? $createCompany->handle('Salon Demo', 'salon-demo', Plan::Business, $owner);
        $addMember->handle($salon, $manager, RoleTemplates::MANAGER);
        $addMember->handle($salon, $staff, RoleTemplates::STAFF);

        // Fizioterapija (osnovni paket): lastnica je zaposlena iz salona, Test User je tu zaposleni
        $physio = Company::where('slug', 'fizio-demo')->first()
            ?? $createCompany->handle('Fizioterapija Demo', 'fizio-demo', Plan::Basic, $staff);
        $addMember->handle($physio, $owner, RoleTemplates::STAFF);
    }

    private function user(string $email, string $name, bool $superadmin = false): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => $name,
            'password' => 'password',
            'email_verified_at' => now(),
            'is_superadmin' => $superadmin,
        ])->save();

        return $user;
    }
}

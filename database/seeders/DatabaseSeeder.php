<?php

namespace Database\Seeders;

use App\Actions\Companies\AddMember;
use App\Actions\Companies\CreateCompany;
use App\Authorization\RoleTemplates;
use App\Enums\Plan;
use App\Models\Company;
use App\Models\ResourceType;
use App\Models\User;
use App\Support\BookingPresets;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Testni podatki (gesla testnih uporabnikov: password; superadmin iz .env). Ponovni zagon ničesar ne podvoji.
     */
    public function run(CreateCompany $createCompany, AddMember $addMember): void
    {
        $this->superadmin();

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

        // Ponudba: po en tip za vsak način rezervacije v salonu, posveti v fizioterapiji
        $this->offer($salon, ['hairdresser', 'group_classes', 'hotel', 'court']);
        $this->offer($physio, ['consulting']);
    }

    /**
     * Doda predloge ponudbe, ki jih podjetje še nima.
     *
     * @param  list<string>  $presets
     */
    private function offer(Company $company, array $presets): void
    {
        foreach ($presets as $preset) {
            $name = BookingPresets::all()[$preset]['type']['name'];
            $exists = ResourceType::withoutGlobalScopes()->where('company_id', $company->id)->where('name', $name)->exists();

            if (! $exists) {
                BookingPresets::apply($company, $preset);
            }
        }
    }

    /**
     * Superadmin iz .env (SUPERADMIN_EMAIL, SUPERADMIN_PASSWORD – geslo ali bcrypt hash), da
     * pravi e-naslov in geslo nista v gitu. Brez nastavitev testni superadmin@moji-termini.test.
     * Geslo obstoječega superadmina se spremeni samo, če je SUPERADMIN_PASSWORD nastavljen.
     */
    private function superadmin(): void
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

    private function user(string $email, string $name): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => $name,
            'password' => 'password',
            'email_verified_at' => now(),
            'is_superadmin' => false,
        ])->save();

        return $user;
    }
}

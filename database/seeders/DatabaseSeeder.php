<?php

namespace Database\Seeders;

use App\Actions\Companies\AddMember;
use App\Actions\Companies\CreateCompany;
use App\Authorization\RoleTemplates;
use App\Models\Company;
use App\Models\Plan;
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
        $this->call(SuperadminSeeder::class);
        $this->demoPlans();

        $owner = $this->user('test@example.com', 'Test User');
        $manager = $this->user('upravitelj@example.com', 'Uršula Upravitelj');
        $staff = $this->user('zaposleni@example.com', 'Zala Zaposlena');

        // Salon: lastnik, upravitelj, zaposlena
        $salon = Company::where('slug', 'salon-demo')->first()
            ?? $createCompany->handle('Salon Demo', 'salon-demo', Plan::byKey('business'), $owner);
        $addMember->handle($salon, $manager, RoleTemplates::MANAGER);
        $addMember->handle($salon, $staff, RoleTemplates::STAFF);

        // Fizioterapija (osnovni paket): lastnica je zaposlena iz salona, Test User je tu zaposleni
        $physio = Company::where('slug', 'fizio-demo')->first()
            ?? $createCompany->handle('Fizioterapija Demo', 'fizio-demo', Plan::byKey('basic'), $staff);
        $addMember->handle($physio, $owner, RoleTemplates::STAFF);

        // Ponudba: po en tip za vsak način rezervacije v salonu, posveti v fizioterapiji
        $this->offer($salon, ['hairdresser', 'group_classes', 'hotel', 'court']);
        $this->offer($physio, ['consulting']);
    }

    /**
     * Testne cene in ugodnosti paketov (paketi sami nastanejo z migracijo), da je cenik viden.
     */
    private function demoPlans(): void
    {
        $demo = [
            'basic' => [
                'description' => 'Za samostojne podjetnike, ki začenjajo s spletnimi rezervacijami.',
                'price_monthly' => 990, 'price_yearly' => 9900, 'max_members' => 2, 'max_offers' => 2,
                'features' => ['Spletne rezervacije 24/7', 'Koledar zasedenosti', 'Seznam strank', 'Potrditve po e-pošti'],
            ],
            'pro' => [
                'description' => 'Za manjše ekipe z več storitvami.',
                'price_monthly' => 2490, 'price_yearly' => 24900, 'max_members' => 10, 'max_offers' => 10,
                'is_featured' => true,
                'features' => ['Vse iz paketa Osnovni', 'Predstavitvena stran podjetja', 'Vloge in pravice zaposlenih', 'Dnevnik sprememb'],
            ],
            'business' => [
                'description' => 'Za podjetja z več lokacijami in velikimi ekipami.',
                'price_monthly' => 4990, 'price_yearly' => 49900,
                'features' => ['Vse iz paketa Pro', 'Neomejeno zaposlenih in ponudb', 'Lastna poddomena', 'Prednostna podpora'],
            ],
        ];

        foreach ($demo as $key => $values) {
            Plan::byKey($key)->update([...$values, 'is_public' => true]);
        }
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

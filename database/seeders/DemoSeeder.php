<?php

namespace Database\Seeders;

use App\Actions\Companies\AddMember;
use App\Actions\Companies\CreateCompany;
use App\Authorization\CompanyContextResolver;
use App\Authorization\RoleTemplates;
use App\Enums\BookingStatus;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Plan;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\Role;
use App\Models\Service;
use App\Models\Timeslot;
use App\Models\User;
use App\Services\Audit;
use App\Services\Booking\BookingException;
use App\Services\Booking\BookingService;
use App\Support\BookingPresets;
use Carbon\CarbonImmutable;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Obsežni testni podatki za ročno testiranje (samo lokalno): 24 podjetij z različnimi paketi in
 * ponudbo, ~320 uporabnikov (zaposleni v enem ali več podjetjih, stranke) in rezervacije za
 * zadnja dva meseca in naslednji mesec. Rezervacije nastanejo prek BookingService, zato
 * upoštevajo delovni čas, zasedenost, zaprtja in kapacitete.
 *
 * Zagon lokalno: php artisan db:seed --class=DemoSeeder (gesla: password, e-naslovi @demo.test).
 * V produkciji (testiranje z uporabniki): php artisan demo:seed — geslo demo računov je treba podati,
 * admin@demo.test tam ni superadmin. Odstranitev: php artisan demo:purge.
 */
class DemoSeeder extends Seeder
{
    private const DOMAIN = 'demo.test';

    private const USERS = 320;

    private Generator $faker;

    /** @var Collection<int, User> */
    private Collection $users;

    /** @var array<int, list<int>> id podjetja => id-ji članov */
    private array $members = [];

    /** @var array<int, User> id podjetja => lastnik */
    private array $owners = [];

    /** Dejanski trenutek zagona (med ustvarjanjem rezervacij se čas premika). */
    private CarbonImmutable $now;

    /** Demo superadmin (admin@demo.test): akter v dnevniku platforme. */
    private User $admin;

    /** Geslo vseh demo računov (lokalno privzeto "password"; v produkciji obvezno podano). */
    private ?string $password = null;

    private string $passwordHash;

    private int $created = 0;

    private int $skipped = 0;

    /** @var array<string, int> */
    private array $reasons = [];

    public function __construct(
        private CreateCompany $createCompany,
        private AddMember $addMember,
        private BookingService $bookings,
        private CompanyContextResolver $contexts,
    ) {}

    public function withPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function run(): void
    {
        if (app()->isProduction() && $this->password === null) {
            throw new RuntimeException('V produkciji demo podatke naloži ukaz php artisan demo:seed (z geslom za demo račune).');
        }

        // Geslo se zgosti enkrat za vse račune
        $this->passwordHash = Hash::make($this->password ?? 'password');

        $this->purge();

        $this->faker = Factory::create('sl_SI');
        $this->faker->seed(2026);
        $this->now = now();

        $this->command->info('Uporabniki …');
        $this->users = $this->createUsers();
        $this->admin = $this->createAdmin();

        $this->command->info('Podjetja, zaposleni in ponudba …');
        $staffPool = $this->users->take(110)->values();
        foreach ($this->companies() as $i => $definition) {
            $this->createCompany($definition, $i, $staffPool);
        }

        $this->command->info('Rezervacije (traja minuto ali dve) …');
        $this->createBookings();
        $this->setCurrentCompanies();
        arsort($this->reasons);
        foreach (array_slice($this->reasons, 0, 15, true) as $r => $c) {
            $this->command->line("  {$c} × {$r}");
        }

        $this->command->info("Rezervacije: {$this->created} ustvarjenih, {$this->skipped} poskusov zavrnjenih (zasedeno, zaprto …).");
        $this->command->info($this->password === null
            ? 'Prijava: superadmin admin@'.self::DOMAIN.' ali npr. '.$this->users->first()?->email.', geslo password.'
            : 'Prijava: npr. '.$this->users->first()?->email.' z geslom, ki ste ga podali.');
    }

    /**
     * Ali so v bazi demo podatki (podjetja s tega seznama ali uporabniki @demo.test).
     */
    public function exists(): bool
    {
        return User::where('email', 'like', '%@'.self::DOMAIN)->exists()
            || Company::whereIn('slug', $this->slugs())->exists();
    }

    /**
     * @return list<string>
     */
    private function slugs(): array
    {
        return array_map(fn (array $c) => Str::slug($c['name']), $this->companies());
    }

    /**
     * Odstrani demo podatke prejšnjega zagona (podjetja s tega seznama in uporabnike @demo.test);
     * ostali podatki ostanejo.
     */
    public function purge(): void
    {
        $ids = Company::whereIn('slug', $this->slugs())->pluck('id');
        $users = User::where('email', 'like', '%@'.self::DOMAIN)->pluck('id');

        if ($ids->isEmpty() && $users->isEmpty()) {
            return;
        }

        $this->command?->info('Brisanje demo podatkov …');

        DB::transaction(function () use ($ids, $users) {
            AuditLog::whereIn('company_id', $ids)->delete();
            DB::table('company_user')->whereIn('company_id', $ids)->orWhereIn('user_id', $users)->delete();
            Booking::withoutGlobalScopes()->whereIn('user_id', $users)->delete();
            Company::whereIn('id', $ids)->delete();
            User::whereIn('id', $users)->delete();
        });

        // Fotografije virov izbrisanih podjetij
        foreach ($ids as $id) {
            Storage::disk('public')->deleteDirectory("companies/{$id}");
        }
    }

    /**
     * Podjetja: ime, paket, predloge ponudbe s spremembami, aktivnost in posebnosti.
     *
     * @return list<array{name: string, plan: string, offers: array<string, array<string, mixed>>, staff?: int, active?: bool, website?: bool, closures?: bool, invitations?: int}>
     */
    private function companies(): array
    {
        return [
            ['name' => 'Frizerski salon Lepotica', 'plan' => 'pro', 'staff' => 4, 'offers' => ['hairdresser' => ['name' => 'Frizerske storitve']], 'closures' => true, 'invitations' => 1],
            ['name' => 'Brivnica Gospod', 'plan' => 'basic', 'staff' => 1, 'offers' => ['hairdresser' => ['name' => 'Britje in striženje', 'allow_guests' => false]]],
            ['name' => 'Konjeniški klub Podkev', 'plan' => 'pro', 'staff' => 3, 'offers' => ['riding' => [], 'group_classes' => ['name' => 'Voltižiranje za otroke']]],
            ['name' => 'Fitnes studio Moč', 'plan' => 'business', 'staff' => 9, 'offers' => ['group_classes' => ['name' => 'Skupinske vadbe'], 'court' => ['name' => 'Squash igrišča']], 'closures' => true, 'invitations' => 2],
            ['name' => 'Joga center Prana', 'plan' => 'basic', 'staff' => 1, 'offers' => ['group_classes' => ['name' => 'Joga']], 'website' => true],
            ['name' => 'Fizioterapija Gibanje', 'plan' => 'pro', 'staff' => 4, 'offers' => ['consulting' => ['name' => 'Fizioterapija', 'requires_approval' => true]]],
            ['name' => 'Zasebna ambulanta Zdravje', 'plan' => 'business', 'staff' => 7, 'offers' => ['consulting' => ['name' => 'Pregledi', 'allow_guests' => false], 'hairdresser' => ['name' => 'Estetska nega']], 'closures' => true],
            ['name' => 'Teniški klub As', 'plan' => 'pro', 'staff' => 2, 'offers' => ['court' => []]],
            ['name' => 'Športni park Zelenica', 'plan' => 'business', 'staff' => 10, 'offers' => ['court' => ['name' => 'Nogometna igrišča'], 'group_classes' => ['name' => 'Rekreacija'], 'riding' => ['name' => 'Ponijada', 'is_active' => false]]],
            ['name' => 'Avtonajem Kolesa', 'plan' => 'pro', 'staff' => 3, 'offers' => ['car_rental' => []], 'invitations' => 1],
            ['name' => 'Kombi najem Selitev', 'plan' => 'basic', 'staff' => 1, 'offers' => ['car_rental' => ['name' => 'Najem kombijev', 'requires_approval' => false]]],
            ['name' => 'Glamping Pod lipo', 'plan' => 'pro', 'staff' => 2, 'offers' => ['glamping' => []], 'closures' => true],
            ['name' => 'Glamping Gozdni mir', 'plan' => 'basic', 'staff' => 0, 'offers' => ['glamping' => ['name' => 'Hiške na drevesu']]],
            ['name' => 'Hotel Sončni breg', 'plan' => 'business', 'staff' => 12, 'offers' => ['hotel' => [], 'court' => ['name' => 'Hotelsko igrišče'], 'consulting' => ['name' => 'Wellness masaže']], 'invitations' => 2],
            ['name' => 'Apartmaji Morska zvezda', 'plan' => 'pro', 'staff' => 2, 'offers' => ['hotel' => ['name' => 'Apartmaji', 'requires_approval' => true]]],
            ['name' => 'Kozmetični salon Biser', 'plan' => 'pro', 'staff' => 5, 'offers' => ['hairdresser' => ['name' => 'Kozmetične storitve'], 'consulting' => ['name' => 'Svetovanje za nego kože']]],
            ['name' => 'Masaže Sprostitev', 'plan' => 'basic', 'staff' => 1, 'offers' => ['consulting' => ['name' => 'Masaže', 'allow_guests' => true]], 'website' => true],
            ['name' => 'Plesna šola Ritem', 'plan' => 'pro', 'staff' => 6, 'offers' => ['group_classes' => ['name' => 'Plesni tečaji']], 'invitations' => 1],
            ['name' => 'Šola jahanja Galop', 'plan' => 'basic', 'staff' => 1, 'offers' => ['riding' => []], 'active' => false],
            ['name' => 'Psihoterapija Most', 'plan' => 'basic', 'staff' => 1, 'offers' => ['consulting' => ['name' => 'Terapevtska srečanja', 'requires_approval' => true, 'allow_guests' => false]]],
            ['name' => 'Wellness Vrelec', 'plan' => 'business', 'staff' => 11, 'offers' => ['hotel' => ['name' => 'Wellness sobe'], 'group_classes' => ['name' => 'Aqua aerobika'], 'consulting' => ['name' => 'Masaže in tretmaji'], 'hairdresser' => ['name' => 'Frizer v hotelu']], 'closures' => true],
            ['name' => 'Badminton center Perce', 'plan' => 'basic', 'staff' => 1, 'offers' => ['court' => ['name' => 'Badminton igrišča']]],
            ['name' => 'Kamp Ob reki', 'plan' => 'pro', 'staff' => 4, 'offers' => ['glamping' => ['name' => 'Mobilne hiške'], 'hotel' => ['name' => 'Bungalovi']]],
            ['name' => 'Salon Stara šola', 'plan' => 'basic', 'staff' => 0, 'offers' => [], 'active' => false],
        ];
    }

    /**
     * @return Collection<int, User>
     */
    private function createUsers(): Collection
    {
        $locales = [null, null, null, null, null, 'sl', 'sl', 'en', 'de', 'hr', 'it'];
        $used = [];

        return collect(range(1, self::USERS))->map(function () use ($locales, &$used) {
            $first = $this->faker->firstName();
            $last = $this->faker->lastName();
            $base = Str::slug($first.'.'.$last, '.');
            $email = $base.'@'.self::DOMAIN;
            for ($n = 2; isset($used[$email]); $n++) {
                $email = $base.$n.'@'.self::DOMAIN;
            }
            $used[$email] = true;

            // Registracije razpršene čez zadnje leto
            $registered = now()->subDays($this->faker->numberBetween(1, 365))->setTime($this->faker->numberBetween(7, 22), $this->faker->numberBetween(0, 59));

            $user = new User;
            $user->forceFill([
                'name' => "{$first} {$last}",
                'email' => $email,
                'password' => $this->passwordHash,
                'locale' => $this->faker->randomElement($locales),
                'email_verified_at' => $this->faker->boolean(95) ? $registered->addMinutes(10) : null,
                'is_superadmin' => false,
                'created_at' => $registered,
                'updated_at' => $registered,
            ])->save();

            return $user;
        });
    }

    /**
     * @param  array{name: string, plan: string, offers: array<string, array<string, mixed>>, staff?: int, active?: bool, website?: bool, closures?: bool, invitations?: int}  $definition
     * @param  Collection<int, User>  $staffPool
     */
    private function createCompany(array $definition, int $index, Collection $staffPool): void
    {
        // Prvih nekaj lastnikov ima dve podjetji
        $owner = $staffPool[$index % 20];
        $company = $this->createCompany->handle($definition['name'], Str::slug($definition['name']), Plan::byKey($definition['plan']), $owner);
        $company->forceFill(['created_at' => now()->subDays($this->faker->numberBetween(30, 300))])->save();

        $this->owners[$company->id] = $owner;
        $this->members[$company->id] = [$owner->id];

        // Zaposleni: del iz skupnega nabora (nekateri so v več podjetjih), omejeno s paketom
        $limit = $company->plan->max_members;
        $count = min($definition['staff'] ?? 0, $limit === null ? PHP_INT_MAX : $limit - 1);
        $candidates = collect($this->faker->shuffleArray($staffPool->slice(20)->values()->all()))->take($count);

        foreach ($candidates->values() as $i => $user) {
            $role = $i === 0 && $count >= 3 ? RoleTemplates::MANAGER : RoleTemplates::STAFF;
            $this->addMember->handle($company, $user, $role);
            $this->members[$company->id][] = $user->id;
        }

        // Nekaj neaktivnih članstev (nekdanji zaposleni)
        if ($count >= 5) {
            $company->members()->updateExistingPivot($candidates->last()->id, ['is_active' => false]);
        }

        foreach ($definition['offers'] as $preset => $overrides) {
            $type = BookingPresets::apply($company, $preset, true, $overrides);
            $this->assignStaff($company, $type);
        }

        if ($definition['website'] ?? false) {
            $company->setModule('website', true);
        }
        if ($definition['closures'] ?? false) {
            $this->createClosures($company);
        }
        $this->createInvitations($company, $owner, $definition['invitations'] ?? 0);

        if (! ($definition['active'] ?? true)) {
            $company->update(['is_active' => false]);
        }

        $this->auditTrail($company, $owner, $candidates->values(), $count);
    }

    private function createAdmin(): User
    {
        $admin = new User;
        $admin->forceFill([
            'name' => 'Demo Superadmin',
            'email' => 'admin@'.self::DOMAIN,
            'password' => $this->passwordHash,
            'email_verified_at' => now()->subYear(),
            // V produkciji je to le akter v dnevniku; superadmina tam določi pravi superadmin
            'is_superadmin' => ! app()->isProduction(),
            'created_at' => now()->subYear(),
        ])->save();

        return $admin;
    }

    /**
     * Zgodovina v dnevniku sprememb, kot bi nastala pri običajni uporabi: nastanek podjetja,
     * pridružitve zaposlenih, vabila, sprememba vloge in paketa, vstopi superadmina.
     *
     * @param  Collection<int, User>  $staff
     */
    private function auditTrail(Company $company, User $owner, Collection $staff, int $count): void
    {
        $start = CarbonImmutable::parse($company->created_at);
        $at = fn (int $days) => $start->addDays($days)->setTime($this->faker->numberBetween(8, 19), $this->faker->numberBetween(0, 59));
        $record = function (CarbonImmutable $when, string $action, string $description, ?User $actor, ?Model $subject = null, array $changes = []) use ($company) {
            if ($when->isFuture()) {
                return;
            }
            Carbon::setTestNow($when);
            Audit::record($action, $company, $description, $subject, $changes, $actor);
            Carbon::setTestNow();
        };
        $days = max(2, (int) $start->diffInDays($this->now));

        $record($at(0), 'company.created', __('Ustvarjeno podjetje :company (paket :plan), lastnik :owner.', [
            'company' => $company->name,
            'plan' => $company->plan->name,
            'owner' => "{$owner->name} ({$owner->email})",
        ]), $this->admin, $company);

        foreach ($staff->take($count) as $i => $user) {
            $role = $i === 0 && $count >= 3 ? RoleTemplates::MANAGER : RoleTemplates::STAFF;
            $joined = $at($this->faker->numberBetween(1, $days - 1));
            $record($joined->subDays(1), 'invitation.sent', __('Vabilo za :email z vlogo :role poslano.', ['email' => $user->email, 'role' => $role]), $owner);
            $record($joined, 'member.joined', __(':user (:email) se je pridružil z vlogo :role.', ['user' => $user->name, 'email' => $user->email, 'role' => $role]), $user, $user);
        }

        if ($count >= 3) {
            // napredovanje in kasneje vrnitev na prejšnjo vlogo
            $user = $staff[1];
            $promoted = $this->faker->numberBetween(1, max(1, $days - 2));
            $record($at($promoted), 'member.role_changed', __(':member: vloga :role → :role2.', [
                'member' => "{$user->name} ({$user->email})", 'role' => RoleTemplates::STAFF, 'role2' => RoleTemplates::MANAGER,
            ]), $owner, $user, ['role' => [RoleTemplates::STAFF, RoleTemplates::MANAGER]]);
            $record($at($this->faker->numberBetween($promoted + 1, max($promoted + 1, $days - 1))), 'member.role_changed', __(':member: vloga :role → :role2.', [
                'member' => "{$user->name} ({$user->email})", 'role' => RoleTemplates::MANAGER, 'role2' => RoleTemplates::STAFF,
            ]), $owner, $user, ['role' => [RoleTemplates::MANAGER, RoleTemplates::STAFF]]);
        }

        if ($company->plan->key !== 'basic' && $this->faker->boolean(50)) {
            $record($at($this->faker->numberBetween(1, $days - 1)), 'company.updated', __('Spremenjeni podatki podjetja :company.', ['company' => $company->name]), $this->admin, $company, ['plan' => ['basic', $company->plan->key]]);
        }

        for ($i = $this->faker->numberBetween(0, 3); $i > 0; $i--) {
            $record($at($this->faker->numberBetween(1, $days)), 'superadmin.entered_company', __('Superadmin :user (:email) je vstopil v podjetje.', ['user' => $this->admin->name, 'email' => $this->admin->email]), $this->admin, $company);
        }

        if (! $company->is_active) {
            $record($at($days - 1), 'company.updated', __('Spremenjeni podatki podjetja :company.', ['company' => $company->name]), $this->admin, $company, ['is_active' => [true, false]]);
        }
    }

    /**
     * Viri (frizerke, terapevti …) dobijo imena zaposlenih, termine vodijo zaposleni.
     */
    private function assignStaff(Company $company, ResourceType $type): void
    {
        $staff = User::whereIn('id', $this->members[$company->id])->get()->shuffle();

        if ($type->booking_mode->value === 'service') {
            foreach (Resource::withoutGlobalScopes()->where('resource_type_id', $type->id)->get() as $i => $resource) {
                if ($user = $staff->get($i)) {
                    $resource->update(['name' => Str::before($user->name, ' '), 'user_id' => $user->id]);
                }
            }

            // Večja podjetja imajo več izvajalcev
            foreach ($staff->slice(2)->take(3) as $user) {
                Resource::create([
                    'company_id' => $company->id,
                    'resource_type_id' => $type->id,
                    'name' => Str::before($user->name, ' '),
                    'user_id' => $user->id,
                    'display_order' => 10 + $user->id,
                ]);
            }
        }

        if ($type->booking_mode->value === 'timeslot') {
            foreach (Timeslot::withoutGlobalScopes()->where('resource_type_id', $type->id)->get() as $slot) {
                $slot->staff()->sync($staff->take($this->faker->numberBetween(1, 2))->pluck('id'));
            }
        }
    }

    /**
     * Prazniki za celo podjetje in dopust posameznega vira.
     */
    private function createClosures(Company $company): void
    {
        $types = ResourceType::withoutGlobalScopes()->where('company_id', $company->id)->get();

        foreach ($types as $type) {
            $day = now()->addDays($this->faker->numberBetween(5, 25))->startOfDay();
            Closure::create([
                'company_id' => $company->id,
                'resource_type_id' => $type->id,
                'starts_at' => $day,
                'ends_at' => $day->copy()->addDay(),
                'reason' => $this->faker->randomElement(['Praznik', 'Inventura', 'Izobraževanje zaposlenih', 'Vzdrževanje']),
            ]);

            $resource = Resource::withoutGlobalScopes()->where('resource_type_id', $type->id)->inRandomOrder()->first();
            if ($resource) {
                $from = now()->addDays($this->faker->numberBetween(8, 20))->startOfDay();
                Closure::create([
                    'company_id' => $company->id,
                    'resource_type_id' => $type->id,
                    'resource_id' => $resource->id,
                    'starts_at' => $from,
                    'ends_at' => $from->copy()->addDays($this->faker->numberBetween(2, 7)),
                    'reason' => $this->faker->randomElement(['Dopust', 'Bolniška', 'Servis']),
                ]);
            }
        }
    }

    /**
     * Odprta in potekla vabila (brez pošiljanja e-pošte).
     */
    private function createInvitations(Company $company, User $owner, int $count): void
    {
        $role = Role::withoutGlobalScopes()->where('company_id', $company->id)->where('name', RoleTemplates::STAFF)->first();

        for ($i = 0; $i < $count && $role && $company->canAddMember(); $i++) {
            Invitation::create([
                'company_id' => $company->id,
                'email' => Str::lower($this->faker->firstName()).'.novi'.$i.'@'.self::DOMAIN,
                'role_id' => $role->id,
                'token_hash' => Invitation::hashToken(Str::random(48)),
                'invited_by' => $owner->id,
                'expires_at' => $i % 2 ? now()->subDays(2) : now()->addDays(5),
            ]);
        }
    }

    /**
     * Aktivno podjetje za zaposlene (prvo izmed njihovih).
     */
    private function setCurrentCompanies(): void
    {
        $byUser = [];
        foreach ($this->members as $companyId => $userIds) {
            foreach ($userIds as $userId) {
                $byUser[$userId] ??= $companyId;
            }
        }

        foreach ($byUser as $userId => $companyId) {
            User::whereKey($userId)->update(['current_company_id' => $companyId]);
        }
    }

    /**
     * Stranke si izberejo 1–4 podjetja in pri njih rezervirajo; dodatno gostje in vnosi osebja.
     */
    private function createBookings(): void
    {
        $types = ResourceType::withoutGlobalScopes()
            ->whereIn('company_id', array_keys($this->owners))
            ->where('is_active', true)
            ->whereHas('company', fn ($q) => $q->where('is_active', true))
            ->get()
            ->groupBy('company_id');

        $companyIds = $types->keys()->all();
        $customers = $this->users->slice(60)->values();

        foreach ($customers as $n => $customer) {
            $favourites = $this->faker->randomElements($companyIds, $this->faker->numberBetween(1, 4));

            foreach ($favourites as $companyId) {
                for ($i = $this->faker->numberBetween(1, 4); $i > 0; $i--) {
                    $this->book($types[$companyId]->random(), $customer);
                }
            }

            if ($n % 25 === 0) {
                $this->command->getOutput()->write('.');
            }
        }

        // Gostje (brez računa) in rezervacije, ki jih vnese osebje
        foreach ($types->flatten() as $type) {
            for ($i = $this->faker->numberBetween(3, 10); $i > 0; $i--) {
                $this->book($type, null, $type->allow_guests && $this->faker->boolean(60) ? 'guest' : 'staff');
            }
        }

        $this->command->newLine();
    }

    /**
     * Ena rezervacija: 40 % v preteklosti (zaključene, neprihodi, odpovedi), sicer v prihodnosti.
     *
     * @param  'customer'|'guest'|'staff'  $as
     */
    private function book(ResourceType $type, ?User $customer, string $as = 'customer'): void
    {
        $owner = $this->owners[$type->company_id];
        $past = $this->faker->boolean(40);
        // Termini se lahko premaknejo do 7 dni naprej (na prvi dan, ko potekajo)
        $maxAhead = max(1, min(30, ($type->max_advance_days ?: 30) - ($type->booking_mode->value === 'timeslot' ? 7 : 0)));
        $date = $past
            ? now()->subDays($this->faker->numberBetween(1, 60))->startOfDay()
            : now()->addDays($this->faker->numberBetween(1, $maxAhead))->startOfDay();

        // Rezervacija je bila oddana nekaj dni pred datumom
        $madeAt = $date->subDays($this->faker->numberBetween(1, min(10, $maxAhead)))->setTime($this->faker->numberBetween(7, 21), $this->faker->numberBetween(0, 59));
        if ($madeAt->isFuture()) {
            // prihodnja rezervacija: oddana v zadnjih tednih, a znotraj okna za rezervacije vnaprej
            $daysAhead = (int) now()->startOfDay()->diffInDays($date);
            $madeAt = now()->subDays($this->faker->numberBetween(0, max(0, min(20, $maxAhead - $daysAhead))))
                ->setTime($this->faker->numberBetween(7, 21), $this->faker->numberBetween(0, 59));
            if ($madeAt->isFuture()) {
                $madeAt = now()->subMinutes($this->faker->numberBetween(5, 300));
            }
        }

        Carbon::setTestNow($madeAt);

        if ($as === 'staff') {
            $this->useCompany($owner, $type->company_id);
        }
        $extra = match ($as) {
            'customer' => ['customer_phone' => $this->phone()],
            'guest' => $this->guest(),
            'staff' => $this->guest() + ['internal_notes' => $this->faker->boolean(30) ? 'Rezervacija po telefonu.' : null],
        };

        try {
            // Kot stranka: če čas ni prost, poskusi z drugim časom ali virom istega dne
            for ($attempt = 1; ; $attempt++) {
                $input = $this->input($type, $date);
                if ($input === null) {
                    $this->skipped++;

                    return;
                }

                try {
                    $booking = $as === 'staff'
                        ? $this->bookings->create($type, $input + $extra, $owner)
                        : $this->bookings->create($type, $input + $extra, $customer, true);
                    break;
                } catch (BookingException $e) {
                    if ($attempt >= 5) {
                        $this->skipped++;
                        $key = $type->booking_mode->value.': '.$e->getMessage();
                        $this->reasons[$key] = ($this->reasons[$key] ?? 0) + 1;

                        return;
                    }
                }
            }
            $this->created++;

            try {
                $this->afterwards($booking, $owner, $past);
            } catch (BookingException) {
                // npr. odpoved ni več mogoča – rezervacija ostane, kot je
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * Pred vnosom osebja nastavi lastniku aktivno podjetje ponudbe (lastnik ima lahko dve podjetji).
     */
    private function useCompany(User $owner, int $companyId): void
    {
        if ($owner->current_company_id !== $companyId) {
            $owner->forceFill(['current_company_id' => $companyId])->save();
            $this->contexts->forget($owner);
        }
    }

    /**
     * Kasnejše spremembe statusa: potrditve, zavrnitve, odpovedi, zaključki in neprihodi.
     */
    private function afterwards(Booking $booking, User $owner, bool $past): void
    {
        // Odpoved stranke še pred začetkom
        if ($this->faker->boolean(10)) {
            Carbon::setTestNow(Carbon::now()->addHours(2));
            $this->bookings->cancel($booking, $booking->user, $this->faker->randomElement([null, 'Zbolel sem.', 'Sprememba načrtov.']));

            return;
        }

        if ($booking->status === BookingStatus::Pending) {
            if (! $past && $this->faker->boolean(40)) {
                return; // še čaka na potrditev
            }
            Carbon::setTestNow(Carbon::now()->addHours($this->faker->numberBetween(1, 20)));
            $reject = $this->faker->numberBetween(1, 100) <= 10;
            $this->bookings->changeStatus($booking, $reject ? BookingStatus::Rejected : BookingStatus::Confirmed, $owner, $reject ? 'Ta termin žal ne gre.' : null);
            if ($reject) {
                return;
            }
        }

        if ($past && $booking->ends_at->lt($this->now)) {
            Carbon::setTestNow($booking->ends_at->addHours(1));
            $this->bookings->changeStatus($booking->refresh(), $this->faker->boolean(93) ? BookingStatus::Completed : BookingStatus::NoShow, $owner);
        }
    }

    /**
     * Vnos za način rezervacije; null, če na ta dan ni ničesar (npr. ni termina).
     *
     * @return array<string, mixed>|null
     */
    private function input(ResourceType $type, CarbonImmutable $date): ?array
    {
        // Če vir izbere stranka, je izbira obvezna
        $resource = fn () => $type->resource_selection->value === 'customer'
            ? Resource::withoutGlobalScopes()->where('resource_type_id', $type->id)->where('is_active', true)->inRandomOrder()->value('id')
            : null;

        switch ($type->booking_mode->value) {
            case 'service':
                $service = Service::withoutGlobalScopes()->where('resource_type_id', $type->id)->inRandomOrder()->first();

                return $service ? [
                    'service_id' => $service->id,
                    'resource_id' => $resource(),
                    'date' => $date->toDateString(),
                    'time' => sprintf('%02d:%02d', $this->faker->numberBetween(8, 18), $this->faker->randomElement([0, 30])),
                ] : null;

            case 'hourly':
                $start = $this->faker->numberBetween(7, 20);

                return [
                    'resource_id' => $resource(),
                    'date' => $date->toDateString(),
                    'start_time' => sprintf('%02d:00', $start),
                    'end_time' => sprintf('%02d:00', $start + $this->faker->numberBetween(1, 2)),
                ];

            case 'timeslot':
                $slots = Timeslot::withoutGlobalScopes()->where('resource_type_id', $type->id)->get();
                for ($i = 0; $i < 7 && ! $slots->contains(fn (Timeslot $s) => $s->occursOn($date)); $i++) {
                    $date = $date->addDay();
                }
                $slot = $slots->filter(fn (Timeslot $s) => $s->occursOn($date))->shuffle()->first();

                return $slot ? [
                    'timeslot_id' => $slot->id,
                    'resource_id' => $resource(),
                    'date' => $date->toDateString(),
                    'quantity' => $this->faker->boolean(85) ? 1 : 2,
                ] : null;

            case 'nightly':
                return [
                    'resource_id' => $resource(),
                    'start_date' => $date->toDateString(),
                    'end_date' => $date->addDays($this->faker->numberBetween(max(1, (int) $type->min_units), max(1, (int) $type->min_units) + 4))->toDateString(),
                    'quantity' => $this->faker->numberBetween(1, 2),
                ];
        }

        return null;
    }

    /**
     * @return array{customer_name: string, customer_email: string, customer_phone: string}
     */
    private function guest(): array
    {
        $name = $this->faker->firstName().' '.$this->faker->lastName();

        return [
            'customer_name' => $name,
            'customer_email' => Str::slug($name, '.').'.gost@'.self::DOMAIN,
            'customer_phone' => $this->phone(),
        ];
    }

    private function phone(): string
    {
        return '0'.$this->faker->randomElement(['30', '31', '40', '41', '51', '64', '70']).' '.$this->faker->numerify('### ###');
    }
}

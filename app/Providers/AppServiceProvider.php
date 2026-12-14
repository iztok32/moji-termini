<?php

namespace App\Providers;

use App\Authorization\CompanyContextResolver;
use App\Authorization\ModuleRegistry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Aktivno podjetje se razreši enkrat na zahtevo (in na opravilo v vrsti)
        $this->app->scoped(CompanyContextResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureMail();

        // Za reverse proxyjem, ki ne pošlje X-Forwarded-Proto: APP_URL https → vsi URL-ji https
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Demo računi (@demo.test) v produkciji ne dobivajo pošte: domena .test ne obstaja in
     * zavrnjena sporočila bi kvarila ugled poštnega strežnika.
     */
    protected function configureMail(): void
    {
        Event::listen(MessageSending::class, function (MessageSending $event): ?bool {
            if (! $this->app->isProduction()) {
                return null;
            }

            $recipients = [...$event->message->getTo(), ...$event->message->getCc(), ...$event->message->getBcc()];

            foreach ($recipients as $address) {
                if (! str_ends_with(strtolower($address->getAddress()), '.test')) {
                    return null;
                }
            }

            return false;
        });
    }

    /**
     * Pravice modulov ("bookings.edit") preverja Gate glede na aktivno podjetje uporabnika
     * (docs/zasnova/vloge-in-pravice.md). Ostale sposobnosti gredo naprej do politik.
     */
    protected function configureAuthorization(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            if (! ModuleRegistry::looksLikePermission($ability)) {
                return $user->is_superadmin ? true : null;
            }

            if (! ModuleRegistry::exists($ability)) {
                // Tipkarska napaka v imenu pravice se ne sme tiho zavrniti med razvojem
                if (! app()->isProduction()) {
                    throw new LogicException("Pravica '{$ability}' ni v registru modulov (config/modules.php).");
                }

                return false;
            }

            return $user->is_superadmin
                || app(CompanyContextResolver::class)->for($user)->allows($ability);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

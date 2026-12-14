<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Symfony\Component\Mime\Email;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Demo podatki za uporabniĹˇko testiranje (tudi v produkciji) in zaĹˇÄŤita poĹˇte za demo raÄŤune.
 */
class DemoDataTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    public function test_seeder_requires_password_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        $this->app->make(DemoSeeder::class)->run();
    }

    public function test_seed_command_requires_strong_password_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('demo:seed', ['--no-interaction' => true])->assertFailed();
        $this->artisan('demo:seed', ['--password' => 'kratko', '--force' => true])->assertFailed();
        $this->assertSame(0, User::count());
    }

    public function test_purge_removes_only_demo_data(): void
    {
        $real = User::factory()->create(['email' => 'pravi@example.com']);
        $realCompany = $this->createCompany(name: 'Pravo podjetje');
        User::factory()->create(['email' => 'ana@demo.test']);
        $demoCompany = $this->createCompany(name: 'Brivnica Gospod');

        $this->artisan('demo:purge')->assertSuccessful();

        $this->assertModelExists($real);
        $this->assertModelExists($realCompany);
        $this->assertDatabaseMissing('users', ['email' => 'ana@demo.test']);
        $this->assertNull(Company::find($demoCompany->id));
        $this->assertFalse($this->app->make(DemoSeeder::class)->exists());
    }

    public function test_mail_to_test_domain_is_dropped_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->assertFalse($this->dispatchSending(['ana@demo.test']));
        $this->assertNull($this->dispatchSending(['ana@demo.test', 'pravi@example.com']));
    }

    public function test_mail_to_test_domain_is_sent_locally(): void
    {
        $this->assertNull($this->dispatchSending(['ana@demo.test']));
    }

    /**
     * @param  list<string>  $to
     */
    private function dispatchSending(array $to): ?bool
    {
        $message = (new Email)->to(...$to)->text('x');

        $result = Event::until(new MessageSending($message));

        return $result === false ? false : null;
    }
}

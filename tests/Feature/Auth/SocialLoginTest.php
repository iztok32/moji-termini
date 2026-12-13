<?php

namespace Tests\Feature\Auth;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use InvalidArgumentException;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as ProviderUser;
use Mockery;
use Tests\TestCase;

/**
 * Prijava, registracija in povezovanje računa z Googlom in Facebookom.
 */
class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'google-id',
            'services.google.client_secret' => 'google-secret',
        ]);
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function returns(string $provider, string $id, ?string $email, string $name = 'Ana Novak', array $raw = []): void
    {
        $user = (new ProviderUser)->setRaw($raw)->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'avatar' => 'https://example.test/a.png',
        ]);

        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with($provider)->andReturn($driver);
    }

    public function test_only_configured_providers_are_offered(): void
    {
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->where('socialProviders', [['key' => 'google', 'label' => 'Google']]));

        $this->get(route('social.redirect', 'facebook'))->assertNotFound();
        $this->get(route('social.redirect', 'google'))->assertRedirectContains('accounts.google.com');
    }

    public function test_new_user_is_registered_with_verified_email(): void
    {
        $this->returns('google', 'g-1', 'ana@example.test');

        $this->get(route('social.callback', 'google'))->assertRedirect(config('fortify.home'));

        $user = User::where('email', 'ana@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Ana Novak', $user->name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'g-1']);
    }

    public function test_existing_user_with_same_email_is_linked(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'Ana@Example.test']);
        $this->returns('google', 'g-1', 'ana@example.test');

        $this->get(route('social.callback', 'google'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
        $this->assertNotNull($user->refresh()->email_verified_at);
        $this->assertSame(1, $user->socialAccounts()->count());
    }

    public function test_linked_account_logs_in_even_if_provider_email_changed(): void
    {
        $user = User::factory()->create();
        $user->socialAccounts()->create(['provider' => 'google', 'provider_id' => 'g-1']);
        $this->returns('google', 'g-1', 'novi@example.test');

        $this->get(route('social.callback', 'google'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('novi@example.test', $user->socialAccounts()->value('email'));
    }

    public function test_missing_or_unverified_email_is_rejected(): void
    {
        $this->returns('google', 'g-1', null);
        $this->get(route('social.callback', 'google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('social');

        $this->returns('google', 'g-2', 'ana@example.test', raw: ['email_verified' => false]);
        $this->get(route('social.callback', 'google'))->assertSessionHasErrors('social');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_cancelled_login_returns_to_login_with_error(): void
    {
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->andThrow(new InvalidArgumentException('access_denied'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

        $this->get(route('social.callback', 'google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('social');
        $this->assertGuest();
    }

    public function test_two_factor_challenge_is_still_required(): void
    {
        $user = User::factory()->withTwoFactor()->create(['email' => 'ana@example.test']);
        $this->returns('google', 'g-1', 'ana@example.test');

        $this->get(route('social.callback', 'google'))->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
        $this->assertSame($user->id, session('login.id'));
    }

    public function test_signed_in_user_connects_and_disconnects_an_account(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.test']);
        $this->returns('google', 'g-1', 'drug@gmail.test');

        $this->actingAs($user)->get(route('social.callback', 'google'))->assertRedirect(route('profile.edit'));
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'google', 'email' => 'drug@gmail.test']);

        $this->actingAs($user)->get(route('profile.edit'))->assertInertia(fn (Assert $page) => $page
            ->where('socialAccounts.0.connected', true)
            ->where('socialAccounts.0.email', 'drug@gmail.test'));

        $this->actingAs($user)->delete(route('social.destroy', 'google'))->assertRedirect(route('profile.edit'));
        $this->assertSame(0, SocialAccount::count());
    }

    public function test_account_linked_to_another_user_cannot_be_connected(): void
    {
        $other = User::factory()->create();
        $other->socialAccounts()->create(['provider' => 'google', 'provider_id' => 'g-1']);
        $user = User::factory()->create();
        $this->returns('google', 'g-1', 'ana@example.test');

        $this->actingAs($user)->get(route('social.callback', 'google'))->assertRedirect(route('profile.edit'));

        $this->assertSame($other->id, SocialAccount::value('user_id'));
        $this->assertSame(0, $user->socialAccounts()->count());
    }
}

<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Izbira jezika vmesnika in barvne teme.
 */
class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_slovenian(): void
    {
        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'sl')
                ->has('locales.en'));
    }

    public function test_browser_language_is_used_when_supported(): void
    {
        $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')
            ->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'de'));

        $this->withHeader('Accept-Language', 'fr-FR')
            ->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'sl'));
    }

    public function test_guest_choice_is_kept_in_session(): void
    {
        $this->from(route('home'))
            ->post(route('locale.update'), ['locale' => 'it'])
            ->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'it'));
    }

    public function test_user_choice_is_saved_to_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('locale.update'), ['locale' => 'hr'])
            ->assertRedirect();

        $this->assertSame('hr', $user->fresh()->locale);
        $this->assertSame('hr', $user->fresh()->preferredLocale());
    }

    public function test_user_locale_wins_over_browser_language(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)
            ->withHeader('Accept-Language', 'de')
            ->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->post(route('locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }

    public function test_translations_are_used_in_messages(): void
    {
        app()->setLocale('en');
        $this->assertSame('Resource added.', __('Vir je dodan.'));

        app()->setLocale('sl');
        $this->assertSame('Vir je dodan.', __('Vir je dodan.'));
        $this->assertSame('Pozdravljeni!', __('Hello!'));
    }

    public function test_color_theme_cookie_sets_data_theme(): void
    {
        $this->withUnencryptedCookie('color_theme', 'rose')
            ->get(route('home'))
            ->assertSee('data-theme="rose"', false);

        $this->withUnencryptedCookie('color_theme', 'neobstojeca')
            ->get(route('home'))
            ->assertDontSee('data-theme=', false);
    }
}

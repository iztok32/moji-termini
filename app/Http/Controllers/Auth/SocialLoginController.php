<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SocialLogin;
use App\Support\SocialProviders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Laravel\Socialite\Facades\Socialite;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Prijava, registracija in povezovanje računa prek ponudnika (Google, Facebook).
 */
class SocialLoginController extends Controller
{
    public function redirect(string $provider): SymfonyRedirect
    {
        abort_unless(SocialProviders::isEnabled($provider), 404);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider, SocialLogin $logins): RedirectResponse
    {
        abort_unless(SocialProviders::isEnabled($provider), 404);
        $current = $request->user();

        try {
            $social = Socialite::driver($provider)->user();
        } catch (Throwable $e) {
            // Uporabnik je prijavo preklical ali pa je potekla (neveljavno stanje)
            report($e);

            return $this->fail($current, __('Prijava s ponudnikom :provider ni uspela. Poskusite znova.', [
                'provider' => SocialProviders::label($provider),
            ]));
        }

        try {
            if ($current instanceof User) {
                $logins->connect($current, $provider, $social);
                Inertia::flash('toast', ['type' => 'success', 'message' => __('Račun :provider je povezan.', [
                    'provider' => SocialProviders::label($provider),
                ])]);

                return to_route('profile.edit');
            }

            $user = $logins->resolve($provider, $social);
        } catch (RuntimeException $e) {
            return $this->fail($current, $e->getMessage());
        }

        // Dvostopenjska prijava velja tudi za prijavo prek ponudnika
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => true]);

            return to_route('two-factor.login');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(config('fortify.home'));
    }

    /**
     * Prekine povezavo z računom ponudnika.
     */
    public function destroy(Request $request, string $provider): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->socialAccounts()->where('provider', $provider)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Povezava z računom :provider je prekinjena.', [
            'provider' => SocialProviders::label($provider),
        ])]);

        return to_route('profile.edit');
    }

    private function fail(?User $current, string $message): RedirectResponse
    {
        if ($current !== null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

            return to_route('profile.edit');
        }

        return to_route('login')->withErrors(['social' => $message]);
    }
}

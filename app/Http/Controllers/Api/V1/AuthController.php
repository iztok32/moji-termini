<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiPresenter;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Throwable;

/**
 * Prijava mobilne aplikacije z žetonom (Sanctum). Dvostopenjska prijava velja tudi tu:
 * brez kode odgovor 422 z "two_factor": true, aplikacija nato pošlje še kodo.
 */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string'],
            'recovery_code' => ['nullable', 'string'],
        ]);

        $user = User::where('email', Str::lower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            if (empty($data['code']) && empty($data['recovery_code'])) {
                return response()->json([
                    'message' => __('Vnesite kodo iz aplikacije za preverjanje.'),
                    'two_factor' => true,
                    'errors' => ['code' => [__('Vnesite kodo iz aplikacije za preverjanje.')]],
                ], 422);
            }

            $this->verifyTwoFactor($user, $data['code'] ?? null, $data['recovery_code'] ?? null);
        }

        return $this->issueToken($user, $data['device_name']);
    }

    public function register(Request $request, CreateNewUser $creator): JsonResponse
    {
        $request->validate(['device_name' => ['required', 'string', 'max:100']]);

        /** @var array<string, string> $input */
        $input = $request->only(['name', 'email', 'password', 'password_confirmation']);
        $user = $creator->create($input);

        // Potrditveno e-sporočilo kot pri registraciji na spletu
        event(new Registered($user));

        return $this->issueToken($user, (string) $request->input('device_name'), 201);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['user' => ApiPresenter::user($user)]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->currentAccessToken()->delete();

        return response()->json(null, 204);
    }

    /** Ponovno pošlje povezavo za potrditev e-naslova. */
    public function resendVerification(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json(['message' => __('Nova povezava za potrditev je poslana na vaš e-naslov.')]);
    }

    private function issueToken(User $user, string $device, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($device)->plainTextToken,
            'user' => ApiPresenter::user($user),
        ], $status);
    }

    private function verifyTwoFactor(User $user, ?string $code, ?string $recoveryCode): void
    {
        if ($code) {
            try {
                $secret = Fortify::currentEncrypter()->decrypt((string) $user->two_factor_secret);
                $valid = app(TwoFactorAuthenticationProvider::class)->verify($secret, $code);
            } catch (Throwable) {
                // Pokvarjena ali neveljavna skrivnost: koda ne more biti pravilna
                $valid = false;
            }

            if ($valid) {
                return;
            }

            throw ValidationException::withMessages(['code' => __('Koda ni pravilna.')]);
        }

        if ($recoveryCode && in_array($recoveryCode, $user->recoveryCodes(), true)) {
            $user->replaceRecoveryCode($recoveryCode);

            return;
        }

        throw ValidationException::withMessages(['recovery_code' => __('Obnovitvena koda ni pravilna.')]);
    }
}

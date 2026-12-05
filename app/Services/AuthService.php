<?php

namespace App\Services;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    /**
     * Authenticate an admin user with rate limiting.
     *
     * @throws ValidationException
     */
    public function login(Request $request, string $adminId, string $password, bool $remember = false): void
    {
        $throttleKey = $this->throttleKey($adminId, (string) $request->ip());

        $this->ensureIsNotRateLimited($request, $throttleKey);

        if (! Auth::attempt(['admin_id' => $adminId, 'password' => $password], $remember)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'admin_id' => 'Invalid Admin ID or password.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
    }

    /**
     * Log out the currently authenticated user and invalidate their session.
     */
    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(Request $request, string $throttleKey): void
    {
        if (! RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            return;
        }

        event(new Lockout($request));

        $seconds = RateLimiter::availableIn($throttleKey);

        throw ValidationException::withMessages([
            'admin_id' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    private function throttleKey(string $adminId, string $ipAddress): string
    {
        return Str::transliterate(Str::lower($adminId).'|'.$ipAddress);
    }
}

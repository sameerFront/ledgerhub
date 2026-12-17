<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginUser
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    /**
     * Attempt a session login, throttled per email + IP address.
     *
     * @throws ThrottleRequestsException when too many attempts were made
     * @throws ValidationException when the credentials are wrong
     */
    public function handle(string $email, string $password, bool $remember, string $ip): User
    {
        $key = $this->throttleKey($email, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw new ThrottleRequestsException(
                __('auth.throttle', ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]),
                headers: ['Retry-After' => $seconds],
            );
        }

        if (! Auth::guard('web')->attempt(['email' => $email, 'password' => $password], $remember)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);

        /** @var User $user */
        $user = Auth::guard('web')->user();

        $this->ensureActiveTenant($user);

        return $user;
    }

    /**
     * Start in the first company when none is selected, or when the user was
     * removed from the selected one.
     */
    private function ensureActiveTenant(User $user): void
    {
        $first = $user->tenants->first();

        if ($user->activeTenant() === null && $first !== null) {
            $user->switchTo($first);
        }
    }

    private function throttleKey(string $email, string $ip): string
    {
        return Str::transliterate(Str::lower($email).'|'.$ip);
    }
}

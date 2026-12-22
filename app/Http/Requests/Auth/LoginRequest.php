<?php

namespace App\Http\Requests\Auth;

use App\Modules\Moderation\Http\Middleware\EnsureUserIsNotSuspended;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// This file checks the login form and stops people guessing passwords.
// It came with Laravel Breeze.
class LoginRequest extends FormRequest
{
    /**
     * The resolved rate limiting throttle key.
     */
    protected ?string $throttleKey = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Anyone can try to log in.
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // An email address and a password are both needed.
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        // First, make sure they haven't had too many wrong tries.
        $this->ensureIsNotRateLimited();

        // Try to log in with the email and password.
        // If it doesn't work, count it as a wrong try and show an error.
        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // Issue #12: the password was right, but a suspended person can't log in.
        // Log them straight back out and say why.
        if (Auth::user()->isSuspended()) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages([
                'email' => EnsureUserIsNotSuspended::MESSAGE,
            ]);
        }

        // It worked, so reset their count of wrong tries.
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        // If they've had fewer than 5 wrong tries, let them carry on.
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        // Otherwise they're locked out for a while. Let the rest of the app know.
        event(new Lockout($this));

        // Work out how long until they can try again, and tell them.
        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        // If I've already worked out the key, reuse it.
        if ($this->throttleKey !== null) {
            return $this->throttleKey;
        }

        // Look up the account for the email they typed, if there is one.
        $email = $this->input('email');

        $user = is_string($email) && $email !== ''
            ? Auth::getProvider()->retrieveByCredentials(['email' => $email])
            : null;

        // The key is the account (or the email typed) plus their IP address,
        // so wrong tries are counted for each person on each device.
        return $this->throttleKey = $user
            ? 'user:'.$user->getAuthIdentifier().'|'.$this->ip()
            : Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}

<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Failed attempts allowed per login + IP before the user is locked out for a minute.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * Logging in is open to every guest.
     */
    public function authorize(): bool
    {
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
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'login' => 'mobile number or email',
        ];
    }

    /**
     * Attempt to authenticate with the given email or mobile number.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        /* Bot players are driven by the game loop and must never be able to sign in. */
        $realPlayersOnly = fn (Builder $query) => $query->where('is_bot', false);

        if (! Auth::attempt([...$this->credentials(), $realPlayersOnly], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Build the credentials, matching on email when the login contains "@", otherwise on mobile.
     *
     * @return array{email?: string, mobile?: string, password: string}
     */
    public function credentials(): array
    {
        $login = trim($this->string('login')->toString());

        if (str_contains($login, '@')) {
            return ['email' => strtolower($login), 'password' => $this->string('password')->toString()];
        }

        return ['mobile' => $this->nationalMobileNumber($login), 'password' => $this->string('password')->toString()];
    }

    /**
     * Strip formatting and any known dial code prefix (e.g. "+91 98765-43210" becomes "9876543210").
     */
    private function nationalMobileNumber(string $login): string
    {
        $compact = preg_replace('/[^\d+]/', '', $login);

        if (str_starts_with($compact, '+')) {
            foreach (array_keys(RegisterRequest::COUNTRY_CODES) as $countryCode) {
                if (str_starts_with($compact, $countryCode)) {
                    return substr($compact, strlen($countryCode));
                }
            }
        }

        return ltrim($compact, '+');
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('login')->toString()).'|'.$this->ip());
    }
}

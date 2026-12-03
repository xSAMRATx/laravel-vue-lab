<?php

/*
 * LoginRequest — checks the login form AND stops password guessing (level 47).
 * Flow: POST /api/login → rules() → AuthController@login calls authenticate() below
 *       → too many wrong passwords? 429 "Too many attempts" → otherwise Auth::attempt().
 *
 * Rate limit idea (same as Laravel's starter kits): only WRONG passwords count.
 * 5 mistakes for the same email from the same IP → locked for a minute. A correct login clears the count.
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'], // "Remember me" keeps you logged in after closing the browser
        ];
    }

    // Try to log in. Throws (→ 422 or 429 JSON) when it fails, so the controller stays tiny.
    public function authenticate(): void
    {
        $key = $this->throttleKey();

        // 1) Locked? Tell the user how long to wait. 429 = "Too Many Requests".
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Try again in {$seconds} seconds.",
            ])->status(429);
        }

        // 2) Check email + password. 'web' guard = Laravel's normal session login (Sanctum uses it for SPAs).
        if (! Auth::guard('web')->attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($key, 60); // count this mistake for 60 seconds

            $left = max(0, self::MAX_ATTEMPTS - RateLimiter::attempts($key));

            throw ValidationException::withMessages([
                'email' => "These details don't match our records. {$left} tries left.",
            ]);
        }

        // 3) Correct → forget the old mistakes.
        RateLimiter::clear($key);
    }

    // "admin@lab.test|127.0.0.1" — one counter per email + IP.
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}

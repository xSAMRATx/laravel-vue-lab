<?php

/*
 * SocialController — "Login with GitHub / Google" with Laravel Socialite (level 55, optional).
 * Flow: Vue link → GET /auth/github/redirect (web route, full page) → GitHub's login page
 *       → GitHub sends you back to /auth/github/callback?code=… → Socialite swaps the code for your profile
 *       → we find or create the User → Auth::login() → back to /levels/55?social=ok
 * No keys in .env? We send you back with ?social=missing-keys and the level explains the setup.
 */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse as IlluminateRedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

class SocialController extends Controller
{
    // Step 1: off to GitHub / Google
    public function redirect(string $provider): RedirectResponse
    {
        if (! $this->hasKeys($provider)) {
            return redirect('/levels/55?social=missing-keys&provider='.$provider);
        }

        return $this->driver($provider)->redirect();
    }

    // Step 2: they send the user back here
    public function callback(string $provider): IlluminateRedirectResponse
    {
        if (! $this->hasKeys($provider)) {
            return redirect('/levels/55?social=missing-keys&provider='.$provider);
        }

        try {
            $social = $this->driver($provider)->user(); // name, email, avatar… from GitHub/Google
        } catch (Throwable) {
            return redirect('/levels/55?social=failed&provider='.$provider); // cancelled, expired code…
        }

        // Same VERIFIED email = same person. An unverified email could be typed in by anyone, and
        // would let them log in to YOUR account here, so we never match on it. No verified email
        // (GitHub can hide it)? Then this becomes a new, separate account with a stand-in email.
        $email = $this->verifiedEmail($provider, $social) ?: $social->getId().'@'.$provider.'.lab';

        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $social->getName() ?: $social->getNickname() ?: 'New user', 'password' => Str::password(32)],
        );

        if ($user->wasRecentlyCreated && Role::where('name', 'editor')->exists()) {
            $user->assignRole('editor'); // same as a normal register (level 46)
        }

        Auth::guard('web')->login($user, remember: true);
        request()->session()->regenerate();

        return redirect('/levels/55?social=ok&provider='.$provider);
    }

    // GitHub: Socialite already returns only your primary, VERIFIED email (it reads /user/emails).
    // Google: the profile says so itself in "email_verified".
    private function verifiedEmail(string $provider, $social): ?string
    {
        if ($provider === 'google' && ! ($social->getRaw()['email_verified'] ?? false)) {
            return null;
        }

        return $social->getEmail();
    }

    private function hasKeys(string $provider): bool
    {
        return filled(config("services.{$provider}.client_id")) && filled(config("services.{$provider}.client_secret"));
    }

    // The callback URL is built from the host you are on, e.g. http://localhost:8000/auth/github/callback
    private function driver(string $provider): AbstractProvider
    {
        return Socialite::driver($provider)->redirectUrl(url("/auth/{$provider}/callback"));
    }
}

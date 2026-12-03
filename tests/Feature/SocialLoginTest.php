<?php

/*
 * Tests for level 55 (Laravel Socialite). We never call GitHub for real: Socialite is replaced by a fake.
 */

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AuthLabSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GithubProvider;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_without_keys_it_explains_instead_of_breaking(): void
    {
        config(['services.github.client_id' => null, 'services.github.client_secret' => null]);

        $this->get('/auth/github/redirect')->assertRedirect('/levels/55?social=missing-keys&provider=github');
        $this->get('/auth/github/callback')->assertRedirect('/levels/55?social=missing-keys&provider=github');
    }

    public function test_with_keys_it_sends_you_to_github_with_our_callback_url(): void
    {
        config(['services.github.client_id' => 'abc', 'services.github.client_secret' => 'xyz']);

        $location = $this->get('/auth/github/redirect')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://github.com/login/oauth/authorize', $location);
        $this->assertStringContainsString(urlencode(url('/auth/github/callback')), $location);
    }

    public function test_callback_creates_the_user_as_editor_and_logs_in(): void
    {
        $this->seed(AuthLabSeeder::class);
        config(['services.github.client_id' => 'abc', 'services.github.client_secret' => 'xyz']);

        $social = (new SocialUser)->map(['id' => '42', 'name' => 'Git Hubber', 'email' => 'hub@example.com', 'nickname' => 'hub']);
        $provider = Mockery::mock(GithubProvider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($social);
        Socialite::shouldReceive('driver')->with('github')->andReturn($provider);

        $this->get('/auth/github/callback?code=fake')->assertRedirect('/levels/55?social=ok&provider=github');

        $user = User::where('email', 'hub@example.com')->first();
        $this->assertSame('Git Hubber', $user->name);
        $this->assertTrue($user->hasRole('editor'));
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_unknown_provider_is_404(): void
    {
        $this->get('/auth/facebook/redirect')->assertNotFound();
    }

    // An unverified Google email must NOT log you in to the account that already uses that email.
    public function test_unverified_google_email_never_takes_over_an_existing_account(): void
    {
        $this->seed(AuthLabSeeder::class);
        config(['services.google.client_id' => 'abc', 'services.google.client_secret' => 'xyz']);

        $social = (new SocialUser)
            ->setRaw(['email_verified' => false])
            ->map(['id' => '77', 'name' => 'Not Admin', 'email' => 'admin@lab.test']);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($social);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback?code=fake')->assertRedirect('/levels/55?social=ok&provider=google');

        $admin = User::where('email', 'admin@lab.test')->first();
        $this->assertNotSame($admin->id, auth('web')->id());                 // not logged in as admin
        $this->assertSame('77@google.lab', auth('web')->user()->email);     // a separate new account instead
    }
}

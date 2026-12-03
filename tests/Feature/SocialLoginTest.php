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
}

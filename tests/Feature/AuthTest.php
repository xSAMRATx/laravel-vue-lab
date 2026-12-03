<?php

/*
 * Tests for module 6 login (levels 45–50): register, login, logout, "who am I?" and the login rate limit.
 * The browser sends a Referer from localhost so Sanctum treats these calls like the real Vue app (cookies + session).
 */

namespace Tests\Feature;

use App\Models\Deal;
use App\Models\User;
use Database\Seeders\AuthLabSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AuthLabSeeder::class);

        // Pretend every request comes from the Vue page on localhost → Sanctum starts a session (stateful).
        $this->withHeader('Referer', 'http://localhost/levels/47');
    }

    public function test_register_creates_an_editor_and_logs_in(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Aziz Test',
            'email' => 'aziz@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])->assertCreated()
            ->assertJsonPath('user.email', 'aziz@example.com')
            ->assertJsonPath('user.roles.0', 'editor')
            ->assertJsonMissingPath('user.password');

        $this->assertAuthenticated('web');
        $this->getJson('/api/user')->assertOk()->assertJsonPath('user.name', 'Aziz Test');
    }

    public function test_register_shows_422_errors_per_field(): void
    {
        $this->postJson('/api/register', [
            'name' => '',
            'email' => 'admin@lab.test', // already taken
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password'])
            ->assertJsonPath('errors.email.0', 'This email already has an account. Try logging in.');
    }

    public function test_login_and_logout(): void
    {
        $this->postJson('/api/login', ['email' => 'viewer@lab.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.roles', ['viewer']);
        $this->assertAuthenticated('web');

        $this->postJson('/api/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_wrong_password_is_422_and_counts_down(): void
    {
        $this->postJson('/api/login', ['email' => 'viewer@lab.test', 'password' => 'nope'])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', "These details don't match our records. 4 tries left.");
        $this->assertGuest('web');
    }

    public function test_five_wrong_passwords_lock_the_login_with_429(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'editor@lab.test', 'password' => 'wrong'])->assertStatus(422);
        }

        // Even the RIGHT password is refused while locked
        $response = $this->postJson('/api/login', ['email' => 'editor@lab.test', 'password' => 'password'])->assertStatus(429);
        $this->assertStringStartsWith('Too many login attempts.', $response->json('errors.email.0'));
        $this->assertGuest('web');

        // Another email from the same IP has its own counter
        $this->postJson('/api/login', ['email' => 'viewer@lab.test', 'password' => 'password'])->assertOk();
    }

    public function test_user_endpoint_is_401_for_guests(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_user_endpoint_lists_roles_and_permissions(): void
    {
        $admin = User::where('email', 'admin@lab.test')->first();

        $this->actingAs($admin)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.roles', ['admin'])
            ->assertJsonPath('user.permissions', ['deals.create', 'deals.edit-any', 'deals.delete-any', 'users.view']);
    }

    public function test_csrf_cookie_route_is_not_the_vue_page(): void
    {
        $this->get('/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
    }

    public function test_status_says_whether_demo_users_and_social_keys_exist(): void
    {
        config(['services.github.client_id' => null, 'services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);

        $this->getJson('/api/auth-lab/status')
            ->assertOk()
            ->assertExactJson(['demoUsers' => true, 'social' => ['github' => false, 'google' => true]]);
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(AuthLabSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(3, Deal::whereNotNull('user_id')->count());
    }
}

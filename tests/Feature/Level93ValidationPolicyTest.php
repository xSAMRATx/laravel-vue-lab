<?php

/*
 * Level 93 — test the unhappy paths: validation (422) and policies (403).
 * Happy-path tests prove the feature works; these prove it refuses politely.
 * That matters most for security: hiding a button in Vue (level 53) is NOT
 * protection — only the server answering 403 is. So we test the server.
 * Run: php artisan test --filter=Level93ValidationPolicyTest
 */

namespace Tests\Feature;

use App\Models\Deal;
use App\Models\User;
use Database\Seeders\AuthLabSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Level93ValidationPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AuthLabSeeder::class); // admin/editor/viewer + their deals (module 6)
    }

    public function test_bad_input_gets_422_with_an_error_for_each_field(): void
    {
        // Empty title + price 0 break StoreDealRequest's rules (level 14).
        $this->postJson('/api/deals', ['title' => '', 'price' => 0])
            ->assertUnprocessable() // 422: "I understood you, but no"
            ->assertJsonValidationErrors(['title', 'price'])
            ->assertJsonPath('errors.title.0', 'Please give the deal a title.');

        // And nothing was saved behind the error's back.
        $this->assertDatabaseCount('deals', 3); // only the 3 seeded owned deals
    }

    public function test_a_guest_gets_401_and_the_wrong_owner_gets_403(): void
    {
        $editorsDeal = Deal::where('user_id', User::where('email', 'editor@lab.test')->value('id'))->first();
        $viewer = User::where('email', 'viewer@lab.test')->first();

        // No login at all → 401 (auth:sanctum, level 49). Controller never runs.
        $this->putJson("/api/owned-deals/{$editorsDeal->id}", ['title' => 'Hack', 'price' => 1])
            ->assertUnauthorized();

        // Logged in, but DealPolicy says "not yours" → 403 (level 51).
        // actingAs() logs a user in for this one fake request — no password needed.
        $this->actingAs($viewer)
            ->putJson("/api/owned-deals/{$editorsDeal->id}", ['title' => 'Hack', 'price' => 1])
            ->assertForbidden();

        // The deal is untouched: a 403 that still saved would be a disaster.
        $this->assertDatabaseHas('deals', ['id' => $editorsDeal->id, 'title' => $editorsDeal->title]);
    }
}

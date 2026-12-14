<?php

/*
 * Level 92 — your first PHPUnit feature test, written slowly on purpose.
 * A feature test boots the whole Laravel app and sends a fake HTTP request,
 * exactly like Vue/axios would — but in milliseconds, with no browser.
 * Every test follows Arrange → Act → Assert:
 *   Arrange: put the database in a known state (factories, level 92's friend)
 *   Act:     send ONE request
 *   Assert:  say what must be true about the response and the database
 * Run just this file:  php artisan test --filter=Level92FirstTest
 * Run everything:      php artisan test
 */

namespace Tests\Feature;

use App\Models\Deal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Level92FirstTest extends TestCase
{
    // RefreshDatabase: every test starts from an empty, freshly migrated
    // database (phpunit.xml points it at in-memory SQLite). Tests can never
    // pollute each other, and your real database.sqlite is never touched.
    use RefreshDatabase; // fresh empty database for every test

    // Test method names start with test_ and read like a sentence:
    // when this fails, the name alone tells you what broke.
    public function test_the_deals_list_answers_with_the_deals_in_the_database(): void
    {
        // Arrange — a factory makes a valid deal; we override only what matters.
        Deal::factory()->create(['title' => 'Dhaka → Bangkok', 'price' => 32000]);

        // Act + Assert — getJson sends GET with JSON headers, like axios.
        $this->getJson('/api/deals')
            ->assertOk()                                   // status 200
            ->assertJsonCount(1)                           // one deal in the array
            ->assertJsonPath('0.title', 'Dhaka → Bangkok') // dig into the JSON
            ->assertJsonPath('0.price_label', 'BDT 32,000');
    }

    public function test_creating_a_deal_stores_it_and_answers_201(): void
    {
        $this->postJson('/api/deals', ['title' => 'Dhaka → Singapore', 'price' => 45000])
            ->assertCreated() // 201, not 200: something new exists now
            ->assertJsonPath('title', 'Dhaka → Singapore');

        // The response could lie; the database cannot. Check both.
        $this->assertDatabaseHas('deals', ['title' => 'Dhaka → Singapore', 'price' => 45000]);
    }
}

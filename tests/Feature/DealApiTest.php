<?php

/*
 * Tests for the deals API (module 2). Each test = one request Vue would send, and what Laravel must answer.
 * Run: php artisan test
 */

namespace Tests\Feature;

use App\Models\Deal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DealApiTest extends TestCase
{
    use RefreshDatabase; // fresh empty database for every test

    public function test_index_lists_deals_newest_first_as_plain_array(): void
    {
        $old = Deal::factory()->create(['title' => 'Old deal']);
        $new = Deal::factory()->create(['title' => 'New deal', 'price' => 32000]);

        $this->getJson('/api/deals')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $new->id)
            ->assertJsonPath('0.price_label', 'BDT 32,000')
            ->assertJsonPath('1.id', $old->id);
    }

    public function test_show_returns_one_deal_and_404_for_missing(): void
    {
        $deal = Deal::factory()->create(['active' => false]);

        $this->getJson("/api/deals/{$deal->id}")
            ->assertOk()
            ->assertJson(['id' => $deal->id, 'title' => $deal->title, 'active' => false]);

        $this->getJson('/api/deals/999')->assertNotFound();
    }

    public function test_store_creates_a_deal_with_201(): void
    {
        $this->postJson('/api/deals', ['title' => 'Dhaka → Singapore', 'price' => 45000])
            ->assertCreated()
            ->assertJsonPath('title', 'Dhaka → Singapore')
            ->assertJsonPath('active', true);

        $this->assertDatabaseHas('deals', ['title' => 'Dhaka → Singapore', 'price' => 45000]);
    }

    public function test_store_returns_422_with_errors_per_field(): void
    {
        $this->postJson('/api/deals', ['title' => '', 'price' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'price'])
            ->assertJsonPath('errors.title.0', 'Please give the deal a title.')
            ->assertJsonPath('errors.price.0', 'Price must be at least 1 Taka.');

        $this->assertDatabaseCount('deals', 0);
    }

    public function test_store_ignores_fields_that_are_not_allowed(): void
    {
        $this->postJson('/api/deals', ['title' => 'Safe deal', 'price' => 1000, 'id' => 555])->assertCreated();

        $this->assertDatabaseMissing('deals', ['id' => 555]);
    }

    public function test_update_changes_a_deal(): void
    {
        $deal = Deal::factory()->create();

        $this->putJson("/api/deals/{$deal->id}", ['title' => 'Changed', 'price' => 1234, 'active' => false])
            ->assertOk()
            ->assertJson(['title' => 'Changed', 'price' => 1234, 'active' => false]);

        $this->putJson("/api/deals/{$deal->id}", ['title' => 'x', 'price' => 10])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_destroy_deletes_with_204(): void
    {
        $deal = Deal::factory()->create();

        $this->deleteJson("/api/deals/{$deal->id}")->assertNoContent();
        $this->assertModelMissing($deal);
        $this->deleteJson("/api/deals/{$deal->id}")->assertNotFound();
    }
}

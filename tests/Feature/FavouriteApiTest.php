<?php

/*
 * Tests for the level-100 final project: the deal wishlist API.
 * Written the way levels 92-94 teach: happy path, 422, and the edge cases
 * (favourite twice, delete twice, deal deleted under a favourite).
 * Run: php artisan test --filter=FavouriteApiTest
 */

namespace Tests\Feature;

use App\Models\Deal;
use App\Models\DealFavourite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavouriteApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_deal_answers_201_and_lists_it_with_its_deal(): void
    {
        $deal = Deal::factory()->create(['title' => 'Dhaka → Bangkok', 'price' => 32000]);

        $this->postJson('/api/favourites', ['deal_id' => $deal->id, 'note' => 'Book before Eid'])
            ->assertCreated()
            ->assertJsonPath('note', 'Book before Eid')
            ->assertJsonPath('deal.title', 'Dhaka → Bangkok')
            ->assertJsonPath('deal.price_label', 'BDT 32,000');

        $this->getJson('/api/favourites')->assertOk()->assertJsonCount(1);
        $this->assertDatabaseHas('deal_favourites', ['deal_id' => $deal->id]);
    }

    public function test_saving_the_same_deal_twice_updates_the_note_instead_of_duplicating(): void
    {
        $deal = Deal::factory()->create();

        $this->postJson('/api/favourites', ['deal_id' => $deal->id, 'note' => 'first'])->assertCreated();
        $this->postJson('/api/favourites', ['deal_id' => $deal->id, 'note' => 'second'])
            ->assertOk() // 200: nothing new, the note changed
            ->assertJsonPath('note', 'second');

        $this->assertDatabaseCount('deal_favourites', 1);
    }

    public function test_bad_input_gets_422(): void
    {
        $this->postJson('/api/favourites', ['deal_id' => 999])->assertUnprocessable()
            ->assertJsonValidationErrors('deal_id');
        $this->postJson('/api/favourites', [])->assertUnprocessable()
            ->assertJsonValidationErrors('deal_id');

        $deal = Deal::factory()->create();
        $this->postJson('/api/favourites', ['deal_id' => $deal->id, 'note' => str_repeat('x', 121)])
            ->assertUnprocessable()->assertJsonValidationErrors('note');
    }

    public function test_removing_a_favourite_answers_204_even_twice(): void
    {
        $favourite = DealFavourite::factory()->create();

        $this->deleteJson("/api/favourites/{$favourite->deal_id}")->assertNoContent();
        $this->assertDatabaseCount('deal_favourites', 0);
        // The Vue toggle can be tapped twice; the second tap is not an error.
        $this->deleteJson("/api/favourites/{$favourite->deal_id}")->assertNoContent();
    }

    public function test_deleting_a_deal_removes_its_favourite(): void
    {
        $favourite = DealFavourite::factory()->create();

        $favourite->deal->delete(); // cascadeOnDelete in the migration

        $this->assertDatabaseCount('deal_favourites', 0);
        $this->getJson('/api/favourites')->assertOk()->assertJsonCount(0);
    }
}

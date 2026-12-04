<?php

/*
 * Tests for the module 7 list endpoints (levels 56–61): /api/trips, /api/qb/trips and /api/scout/trips.
 * Every test starts from the same 60 trips in ListLabSeeder, so the numbers below are always the same.
 */

namespace Tests\Feature;

use App\Models\Deal;
use App\Models\Trip;
use App\Models\User;
use Database\Seeders\ListLabSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripListApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ListLabSeeder::class);
    }

    public function test_trips_are_paginated_with_meta_and_links(): void
    {
        $response = $this->getJson('/api/trips?per_page=8&page=2')->assertOk();

        $response->assertJsonCount(8, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 8) // 60 trips / 8 per page
            ->assertJsonPath('meta.total', 60)
            ->assertJsonPath('meta.from', 9)
            ->assertJsonStructure(['data' => [['id', 'title', 'city', 'airline', 'price', 'price_label', 'nights', 'active', 'departs_on']], 'links' => ['next', 'prev'], 'cities']);
        $this->assertStringContainsString('page=3', $response->json('links.next'));
        $this->assertStringContainsString('per_page=8', $response->json('links.next')); // withQueryString()
    }

    public function test_the_default_page_size_is_10_and_per_page_is_limited(): void
    {
        $this->getJson('/api/trips')->assertOk()->assertJsonCount(10, 'data');
        $this->getJson('/api/trips?per_page=500')->assertUnprocessable()->assertJsonValidationErrors('per_page');
        $this->getJson('/api/trips?page=0')->assertUnprocessable()->assertJsonValidationErrors('page');
    }

    public function test_search_looks_in_title_city_and_airline(): void
    {
        $this->getJson('/api/trips?search=bangkok')->assertOk()->assertJsonPath('meta.total', 5);
        $this->getJson('/api/trips?search=emirates')->assertOk()->assertJsonPath('meta.total', 5);  // airline
        $this->getJson('/api/trips?search=nothing-like-this')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_search_and_a_filter_are_combined_with_and(): void
    {
        $all = $this->getJson('/api/trips?search=novoair')->json('meta.total');        // Kolkata + Cox's Bazar = 10
        $active = $this->getJson('/api/trips?search=novoair&active=1')->json('meta.total');

        $this->assertSame(10, $all);
        $this->assertSame(Trip::where('airline', 'Novoair')->where('active', true)->count(), $active);
        $this->assertLessThan($all, $active);
    }

    public function test_filters_city_status_and_price_range(): void
    {
        $this->getJson('/api/trips?city=Dubai')->assertJsonPath('meta.total', 5);
        $this->getJson('/api/trips?active=0')->assertJsonPath('meta.total', Trip::where('active', false)->count());

        $prices = collect($this->getJson('/api/trips?min_price=20000&max_price=30000&per_page=50')->json('data'))->pluck('price');
        $this->assertNotEmpty($prices);
        $this->assertTrue($prices->every(fn ($price) => $price >= 20000 && $price <= 30000));
    }

    public function test_only_a_max_price_works_without_a_min_price(): void
    {
        $this->getJson('/api/trips?max_price=10000')->assertOk()->assertJsonPath('meta.total', Trip::where('price', '<=', 10000)->count());
    }

    public function test_a_price_range_the_wrong_way_round_is_a_422(): void
    {
        $this->getJson('/api/trips?min_price=30000&max_price=20000')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_price' => 'The highest price must be at least the lowest price.']);
    }

    public function test_sort_by_an_allowed_column_in_both_directions(): void
    {
        $asc = collect($this->getJson('/api/trips?sort=price&direction=asc&per_page=50')->json('data'))->pluck('price');
        $desc = collect($this->getJson('/api/trips?sort=price&direction=desc&per_page=50')->json('data'))->pluck('price');

        $this->assertSame($asc->sort()->values()->all(), $asc->all());
        $this->assertSame($desc->sortDesc()->values()->all(), $desc->all());
    }

    public function test_unknown_sort_columns_and_directions_are_rejected(): void
    {
        $this->getJson('/api/trips?sort=password')->assertUnprocessable()->assertJsonValidationErrors('sort');
        $this->getJson('/api/trips?sort=price;drop table trips')->assertUnprocessable()->assertJsonValidationErrors('sort');
        $this->getJson('/api/trips?sort=price&direction=sideways')->assertUnprocessable()->assertJsonValidationErrors('direction');
        $this->getJson('/api/trips?active=maybe')->assertUnprocessable()->assertJsonValidationErrors('active');
        $this->assertSame(60, Trip::count()); // nothing was harmed
    }

    public function test_query_builder_filters_and_sorts(): void
    {
        $response = $this->getJson('/api/qb/trips?filter[city]=Dubai&sort=-price')->assertOk();
        $prices = collect($response->json('data'))->pluck('price');

        $this->assertCount(5, $prices);
        $this->assertSame($prices->sortDesc()->values()->all(), $prices->all());
        $this->assertTrue(collect($response->json('data'))->every(fn ($trip) => $trip['city'] === 'Dubai'));

        $this->getJson('/api/qb/trips?filter[title]=kathmandu')->assertJsonPath('meta.total', 5); // partial, any case
        $this->getJson('/api/qb/trips?filter[max_price]=6000')->assertJsonPath('meta.total', Trip::where('price', '<=', 6000)->count());
    }

    public function test_query_builder_refuses_filters_and_sorts_that_are_not_allowed(): void
    {
        $this->getJson('/api/qb/trips?filter[password]=x')->assertStatus(400);
        $this->getJson('/api/qb/trips?sort=-created_at')->assertStatus(400);
    }

    public function test_scout_database_driver_searches_and_filters(): void
    {
        $this->assertSame('database', config('scout.driver'));

        $this->getJson('/api/scout/trips?q=emir')->assertOk()->assertJsonPath('meta.total', 5)->assertJsonPath('driver', 'database');
        $this->getJson('/api/scout/trips?q=novoair&only_active=1')
            ->assertOk()
            ->assertJsonPath('meta.total', Trip::where('airline', 'Novoair')->where('active', true)->count());
        $this->getJson('/api/scout/trips')->assertOk()->assertJsonPath('meta.total', 60); // empty search = everything
        $this->getJson('/api/scout/trips?q='.str_repeat('x', 61))->assertUnprocessable();
    }

    public function test_the_seeder_can_run_again_without_duplicates_or_touching_other_data(): void
    {
        $deal = Deal::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->seed(ListLabSeeder::class); // second time

        $this->assertSame(60, Trip::count());
        $this->assertModelExists($deal);
    }

    public function test_the_list_routes_are_read_only(): void
    {
        $this->postJson('/api/trips', ['title' => 'x'])->assertStatus(405);
        $this->deleteJson('/api/trips/1')->assertNotFound();
    }
}

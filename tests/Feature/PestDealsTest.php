<?php

/*
 * Level 95 — the same feature tests as level 92, in Pest syntax.
 * Compare with tests/Feature/Level92FirstTest.php: no class, no test_
 * prefix, and expect() reads left-to-right like a sentence.
 * Underneath it is still PHPUnit — Pest just removes the ceremony.
 * Run: vendor/bin/pest --filter="pest"   or   php artisan test
 */

use App\Models\Deal;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Pest equivalent of "use RefreshDatabase;" inside the class.
uses(RefreshDatabase::class);

test('pest: the deals list answers with the deals in the database', function () {
    Deal::factory()->create(['title' => 'Dhaka → Bangkok', 'price' => 32000]);

    $this->getJson('/api/deals')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.price_label', 'BDT 32,000');
});

test('pest: creating a deal stores it and answers 201', function () {
    $this->postJson('/api/deals', ['title' => 'Dhaka → Singapore', 'price' => 45000])
        ->assertCreated();

    // expect() is Pest's assertion style; assertDatabaseHas still works too.
    expect(Deal::count())->toBe(1)
        ->and(Deal::first()->title)->toBe('Dhaka → Singapore');
});

// Datasets: one test body, many inputs. Each row runs as its own test,
// so a failure says exactly which input broke. Great for validation rules.
test('pest: bad deal input is refused with 422', function (array $payload) {
    $this->postJson('/api/deals', $payload)->assertUnprocessable();
})->with([
    'empty title' => [['title' => '', 'price' => 1000]],
    'title too short' => [['title' => 'x', 'price' => 1000]],
    'price zero' => [['title' => 'Valid title', 'price' => 0]],
    'price missing' => [['title' => 'Valid title']],
]);

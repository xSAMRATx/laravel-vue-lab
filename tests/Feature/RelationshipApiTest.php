<?php

/*
 * Tests for module 9 (levels 67–73): airlines/deals one-to-many, eager loading query
 * counts, the parent select, many-to-many pivot sync, withCount, drag order, activity log.
 * Run: php artisan test --filter=RelationshipApiTest
 */

namespace Tests\Feature;

use App\Models\Airline;
use App\Models\Deal;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\RelationshipLabSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class RelationshipApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_airlines_come_with_their_deals_nested_and_a_deal_knows_its_airline(): void
    {
        $biman = Airline::create(['name' => 'Biman Bangladesh', 'country' => 'Bangladesh']);
        $empty = Airline::create(['name' => 'Qatar Airways', 'country' => 'Qatar']);
        $deal = Deal::factory()->create(['title' => 'Dhaka → Dubai return', 'airline_id' => $biman->id]);
        Deal::factory()->create(['title' => 'Owned deal', 'airline_id' => $biman->id, 'user_id' => User::factory()->create()->id]);

        $response = $this->getJson('/api/airlines')->assertOk()->assertJsonCount(2);
        $bimanRow = collect($response->json())->firstWhere('id', $biman->id);
        $this->assertSame(['Dhaka → Dubai return'], array_column($bimanRow['deals'], 'title')); // owned deal stays hidden
        $emptyRow = collect($response->json())->firstWhere('id', $empty->id);
        $this->assertSame([], $emptyRow['deals']);

        // The other direction: deal → airline (belongsTo), nested in the deal JSON.
        $this->getJson("/api/deals/{$deal->id}")->assertOk()
            ->assertJsonPath('airline_id', $biman->id)
            ->assertJsonPath('airline.name', 'Biman Bangladesh');
    }

    public function test_eager_loading_demo_counts_real_queries(): void
    {
        foreach (['A Air', 'B Air', 'C Air'] as $name) {
            $airline = Airline::create(['name' => $name]);
            Deal::factory()->create(['airline_id' => $airline->id]);
        }

        $lazy = $this->getJson('/api/eager-loading-demo?mode=lazy')->assertOk();
        $eager = $this->getJson('/api/eager-loading-demo?mode=eager')->assertOk();

        // Lazy = 1 (airlines) + 3 (one deals query per airline). Eager = 1 + 1, whatever N is.
        $lazy->assertJsonPath('query_count', 4)->assertJsonPath('airlines_count', 3);
        $eager->assertJsonPath('query_count', 2);
        $this->assertSame($lazy->json('airlines'), $eager->json('airlines')); // same data, fewer queries

        $this->getJson('/api/eager-loading-demo?mode=fast')->assertUnprocessable()->assertJsonValidationErrors('mode');
    }

    public function test_a_deal_can_be_created_and_edited_with_a_parent_airline(): void
    {
        $airline = Airline::create(['name' => 'Novoair']);
        $other = Airline::create(['name' => 'US-Bangla']);

        $created = $this->postJson('/api/deals', [
            'title' => 'Dhaka → Sylhet', 'price' => 4500, 'airline_id' => $airline->id,
        ])->assertCreated()
            ->assertJsonPath('airline_id', $airline->id)
            ->assertJsonPath('airline.name', 'Novoair');

        $id = $created->json('id');
        $this->putJson("/api/deals/{$id}", [
            'title' => 'Dhaka → Sylhet', 'price' => 5000, 'airline_id' => $other->id,
        ])->assertOk()->assertJsonPath('airline.name', 'US-Bangla');

        // No airline is allowed too (nullable), but a made-up id is a 422.
        $this->putJson("/api/deals/{$id}", [
            'title' => 'Dhaka → Sylhet', 'price' => 5000, 'airline_id' => null,
        ])->assertOk()->assertJsonPath('airline_id', null)->assertJsonPath('airline', null);

        $this->postJson('/api/deals', [
            'title' => 'Dhaka → Nowhere', 'price' => 1000, 'airline_id' => 999999,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['airline_id' => 'Please choose an airline from the list.']);
    }

    public function test_tags_sync_with_pivot_data_and_detach_what_is_unticked(): void
    {
        $deal = Deal::factory()->create();
        $beach = Tag::create(['name' => 'Beach', 'slug' => 'beach']);
        $family = Tag::create(['name' => 'Family', 'slug' => 'family']);

        $this->getJson("/api/deals/{$deal->id}/tags")->assertOk()
            ->assertJsonCount(0, 'deal.tags')->assertJsonCount(2, 'all_tags');

        // Attach both; Beach is featured ON THIS DEAL (the pivot column).
        $response = $this->putJson("/api/deals/{$deal->id}/tags", ['tags' => [
            ['id' => $beach->id, 'is_featured' => true],
            ['id' => $family->id, 'is_featured' => false],
        ]])->assertOk();
        $this->assertSame(
            [['Beach', true], ['Family', false]],
            collect($response->json('deal.tags'))->map(fn ($t) => [$t['name'], $t['is_featured']])->all()
        );
        $this->assertDatabaseHas('deal_tag', ['deal_id' => $deal->id, 'tag_id' => $beach->id, 'is_featured' => 1]);

        // Sync again with only Family, now featured: Beach is detached, pivot updated.
        $this->putJson("/api/deals/{$deal->id}/tags", ['tags' => [
            ['id' => $family->id, 'is_featured' => true],
        ]])->assertOk()->assertJsonCount(1, 'deal.tags')
            ->assertJsonPath('deal.tags.0.is_featured', true);
        $this->assertDatabaseMissing('deal_tag', ['deal_id' => $deal->id, 'tag_id' => $beach->id]);

        // Empty list detaches everything; a made-up tag id is a 422.
        $this->putJson("/api/deals/{$deal->id}/tags", ['tags' => []])->assertOk()->assertJsonCount(0, 'deal.tags');
        $this->putJson("/api/deals/{$deal->id}/tags", ['tags' => [['id' => 999999]]])
            ->assertUnprocessable()->assertJsonValidationErrors('tags.0.id');

        // Owned deals stay hidden from the open demo.
        $owned = Deal::factory()->create(['user_id' => User::factory()->create()->id]);
        $this->getJson("/api/deals/{$owned->id}/tags")->assertNotFound();
        $this->putJson("/api/deals/{$owned->id}/tags", ['tags' => []])->assertNotFound();
    }

    public function test_counts_come_from_with_count_and_sort_by_count(): void
    {
        $busy = Airline::create(['name' => 'Busy Air']);
        $quiet = Airline::create(['name' => 'Quiet Air']);
        $beach = Tag::create(['name' => 'Beach', 'slug' => 'beach']);
        $deals = Deal::factory()->count(2)->create(['airline_id' => $busy->id]);
        Deal::factory()->create(['airline_id' => $quiet->id]);
        $deals->each(fn (Deal $deal) => $deal->tags()->attach($beach->id));

        $desc = $this->getJson('/api/relationship-counts')->assertOk();
        $desc->assertJsonPath('airlines.0.name', 'Busy Air')->assertJsonPath('airlines.0.deals_count', 2)
            ->assertJsonPath('airlines.1.deals_count', 1)
            ->assertJsonPath('tags.0.name', 'Beach')->assertJsonPath('tags.0.deals_count', 2);
        $this->assertArrayNotHasKey('deals', $desc->json('airlines.0')); // counted, not loaded

        $this->getJson('/api/relationship-counts?direction=asc')->assertOk()
            ->assertJsonPath('airlines.0.name', 'Quiet Air');
        $this->getJson('/api/relationship-counts?direction=sideways')->assertUnprocessable();
    }

    public function test_drag_order_is_saved_and_survives_a_reload(): void
    {
        $a = Deal::factory()->create(['title' => 'A deal']);
        $b = Deal::factory()->create(['title' => 'B deal']);
        $c = Deal::factory()->create(['title' => 'C deal']);

        $this->putJson('/api/deal-order', ['ids' => [$c->id, $a->id, $b->id]])->assertOk()
            ->assertJsonPath('0.id', $c->id)->assertJsonPath('0.sort_order', 1)
            ->assertJsonPath('2.sort_order', 3);

        // A fresh GET (the "reload") returns the same order.
        $this->getJson('/api/deal-order')->assertOk()
            ->assertJsonPath('0.title', 'C deal')->assertJsonPath('1.title', 'A deal')->assertJsonPath('2.title', 'B deal');
        $this->assertSame(1, $c->fresh()->sort_order);

        $this->putJson('/api/deal-order', ['ids' => [$a->id, $a->id]])->assertUnprocessable()->assertJsonValidationErrors('ids.1');
        $this->putJson('/api/deal-order', ['ids' => [999999]])->assertUnprocessable()->assertJsonValidationErrors('ids.0');

        $owned = Deal::factory()->create(['user_id' => User::factory()->create()->id]);
        $this->putJson('/api/deal-order', ['ids' => [$owned->id]])->assertUnprocessable()->assertJsonValidationErrors('ids');
    }

    public function test_activity_log_records_who_changed_what_with_old_and_new_values(): void
    {
        $created = $this->postJson('/api/deals', ['title' => 'Dhaka → Sylhet', 'price' => 4500])->assertCreated();
        $id = $created->json('id');

        // A guest edit: causer is null, but old → new is recorded.
        $this->putJson("/api/deals/{$id}", ['title' => 'Dhaka → Sylhet', 'price' => 5000])->assertOk();
        $feed = $this->getJson('/api/activities')->assertOk();
        $feed->assertJsonPath('activities.0.event', 'updated')
            ->assertJsonPath('activities.0.causer', null)
            ->assertJsonPath('activities.0.deal_title', 'Dhaka → Sylhet');
        $priceChange = collect($feed->json('activities.0.changes'))->firstWhere('field', 'price');
        $this->assertSame(['field' => 'price', 'old' => 4500, 'new' => 5000], $priceChange);
        $feed->assertJsonPath('activities.1.event', 'created');

        // A logged-in edit names the causer.
        $user = User::factory()->create(['name' => 'Editor One']);
        $this->actingAs($user)->putJson("/api/deals/{$id}", ['title' => 'Dhaka → Sylhet return', 'price' => 5000])->assertOk();
        $this->getJson('/api/activities')->assertOk()->assertJsonPath('activities.0.causer', 'Editor One');

        // Tag sync is logged by hand (pivot changes are not model changes)…
        $tag = Tag::create(['name' => 'Beach', 'slug' => 'beach']);
        $this->putJson("/api/deals/{$id}/tags", ['tags' => [['id' => $tag->id, 'is_featured' => true]]])->assertOk();
        $this->getJson('/api/activities')->assertOk()
            ->assertJsonPath('activities.0.description', 'Deal tags updated')
            ->assertJsonPath('activities.0.tags.0', 'Beach');

        // …but reordering (sort_order is not a watched column) adds nothing.
        $before = Activity::count();
        $this->putJson('/api/deal-order', ['ids' => [$id]])->assertOk();
        $this->assertSame($before, Activity::count());
    }

    public function test_relationship_seeder_is_idempotent_and_backfills_old_deals(): void
    {
        $old = Deal::factory()->create(['title' => 'My old deal']); // no airline, no order
        $owned = Deal::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->seed(RelationshipLabSeeder::class);
        $this->seed(RelationshipLabSeeder::class); // safe to run again

        $this->assertDatabaseCount('airlines', 5);
        $this->assertDatabaseCount('tags', 6);
        $this->assertNotNull($old->fresh()->airline_id);       // backfilled
        $this->assertGreaterThan(0, $old->fresh()->sort_order);
        $this->assertNull($owned->fresh()->airline_id);        // owned deals untouched
        // Sample deals exist (created because only non-sample lab deals were there? no:
        // $old is a lab deal, so samples are NOT recreated) — pivot rows stay stable.
        $pivotCount = Deal::query()->whereNull('user_id')->withCount('tags')->get()->sum('tags_count');
        $this->seed(RelationshipLabSeeder::class);
        $this->assertSame($pivotCount, Deal::query()->whereNull('user_id')->withCount('tags')->get()->sum('tags_count'));
    }
}

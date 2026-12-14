<?php

/*
 * RelationshipLabSeeder — airlines and tags for module 9 (levels 67–73).
 * Run it (safe to run again): php artisan db:seed --class=RelationshipLabSeeder
 * Flow: makes the airlines/tags if missing → gives old lab deals an airline (backfill)
 *       → attaches sample tags → sets the starting drag order for level 72.
 * It never touches your level progress or users, and it does not delete deals or tags
 * you added yourself. Re-running only fills gaps: an airline/order you changed stays changed.
 */

namespace Database\Seeders;

use App\Models\Airline;
use App\Models\Deal;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class RelationshipLabSeeder extends Seeder
{
    public function run(): void
    {
        $airlines = collect([
            ['name' => 'Biman Bangladesh', 'country' => 'Bangladesh'],
            ['name' => 'US-Bangla', 'country' => 'Bangladesh'],
            ['name' => 'Novoair', 'country' => 'Bangladesh'],
            ['name' => 'Emirates', 'country' => 'UAE'],
            ['name' => 'Qatar Airways', 'country' => 'Qatar'],
        ])->mapWithKeys(fn (array $row) => [$row['name'] => Airline::firstOrCreate(['name' => $row['name']], $row)]);

        $tags = collect([
            ['name' => 'Beach', 'slug' => 'beach'],
            ['name' => 'Family', 'slug' => 'family'],
            ['name' => 'Budget', 'slug' => 'budget'],
            ['name' => 'Honeymoon', 'slug' => 'honeymoon'],
            ['name' => 'Business', 'slug' => 'business'],
            ['name' => 'Direct flight', 'slug' => 'direct-flight'],
        ])->mapWithKeys(fn (array $row) => [$row['slug'] => Tag::firstOrCreate(['slug' => $row['slug']], $row)]);

        // Deleted every sample deal? Bring the same five back so module 9 has data.
        // (Only when there are NO lab deals left — your own deals are never duplicated.)
        if (Deal::query()->whereNull('user_id')->doesntExist()) {
            foreach ([
                ['title' => 'Dhaka → Bangkok return', 'price' => 32000, 'active' => true],
                ['title' => 'Dhaka → Kuala Lumpur return', 'price' => 41500, 'active' => true],
                ['title' => 'Dhaka → Dubai return', 'price' => 58000, 'active' => true],
                ['title' => 'Dhaka → Kathmandu return', 'price' => 24500, 'active' => false],
                ['title' => 'Dhaka → Cox\'s Bazar one way', 'price' => 6500, 'active' => true],
            ] as $deal) {
                Deal::create($deal);
            }
        }

        // Which airline + tags each sample deal gets. Unknown lab deals (ones you made)
        // get the next airline in turn, but only if they have none yet.
        $plan = [
            'Dhaka → Bangkok return' => ['US-Bangla', ['family' => false, 'direct-flight' => true]],
            'Dhaka → Kuala Lumpur return' => ['Biman Bangladesh', ['family' => false, 'business' => false]],
            'Dhaka → Dubai return' => ['Emirates', ['business' => true, 'honeymoon' => false]],
            'Dhaka → Kathmandu return' => ['Biman Bangladesh', ['budget' => true, 'family' => false]],
            'Dhaka → Cox\'s Bazar one way' => ['Novoair', ['beach' => true, 'budget' => false, 'family' => false]],
        ];

        $labDeals = Deal::query()->whereNull('user_id')->orderBy('id')->get();
        $airlineList = $airlines->values();
        $nextOrder = (int) $labDeals->max('sort_order');

        foreach ($labDeals as $index => $deal) {
            [$airlineName, $dealTags] = $plan[$deal->title] ?? [null, []];

            // saveQuietly: seeding is not a user change, so level 73's log stays clean.
            $deal->forceFill([
                'airline_id' => $deal->airline_id ?? ($airlineName ? $airlines[$airlineName]->id : $airlineList[$index % $airlineList->count()]->id),
                'sort_order' => $deal->sort_order ?: ++$nextOrder,
            ])->saveQuietly();

            if ($dealTags) {
                // syncWithoutDetaching: add the sample tags (with pivot data), keep any you added.
                $deal->tags()->syncWithoutDetaching(
                    collect($dealTags)->mapWithKeys(fn (bool $featured, string $slug) => [$tags[$slug]->id => ['is_featured' => $featured]])->all()
                );
            }
        }

        $this->command?->info('RelationshipLabSeeder: '.$airlines->count().' airlines, '.$tags->count().' tags, '.$labDeals->count().' lab deals linked for levels 67–73.');
    }
}

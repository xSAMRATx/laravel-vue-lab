<?php

/*
 * ListLabSeeder — 60 sample trips for module 7 (levels 56–61), enough to need several pages.
 * Run it (safe to run again): php artisan db:seed --class=ListLabSeeder
 * Flow: this file → empties ONLY the trips table → inserts the same 60 trips every time.
 * It never touches your level progress, deals or users.
 */

namespace Database\Seeders;

use App\Models\Trip;
use Illuminate\Database\Seeder;

class ListLabSeeder extends Seeder
{
    public function run(): void
    {
        // Destination => [starting price in Taka, airline]
        $cities = [
            'Bangkok' => [28000, 'Biman Bangladesh'],
            'Kuala Lumpur' => [36000, 'Malaysia Airlines'],
            'Dubai' => [52000, 'Emirates'],
            'Kathmandu' => [21000, 'US-Bangla'],
            'Singapore' => [44000, 'Singapore Airlines'],
            'Kolkata' => [9000, 'Novoair'],
            'Delhi' => [19000, 'IndiGo'],
            'Doha' => [55000, 'Qatar Airways'],
            'Istanbul' => [78000, 'Turkish Airlines'],
            'Maldives' => [47000, 'US-Bangla'],
            'Cox\'s Bazar' => [6500, 'Novoair'],
            'Sylhet' => [4500, 'Biman Bangladesh'],
        ];

        $rows = [];
        $now = now();
        foreach ($cities as $city => [$price, $airline]) {
            // 5 departures per city, one every 2 weeks from 2027-01-04
            for ($i = 0; $i < 5; $i++) {
                $rows[] = [
                    'title' => "Dhaka → {$city}",
                    'city' => $city,
                    'airline' => $airline,
                    'price' => $price + $i * 1500,                 // later trips cost a bit more
                    'nights' => 2 + ($i % 4) * 2,                  // 2, 4, 6, 8, 2 nights
                    'active' => ($i + strlen($city)) % 5 !== 0,    // roughly 1 in 5 is inactive
                    'departs_on' => now()->setDate(2027, 1, 4)->addWeeks($i * 2 + strlen($city) % 3)->toDateString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        // delete() + one insert() = same data on every PC, every time.
        // insert() skips model events, so Scout has nothing to sync (the database driver doesn't need an index anyway).
        Trip::query()->delete();
        Trip::insert($rows);

        $this->command?->info('ListLabSeeder: '.count($rows).' trips ready for levels 56–61.');
    }
}

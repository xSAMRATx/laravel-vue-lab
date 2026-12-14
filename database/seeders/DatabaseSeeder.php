<?php

/*
 * DatabaseSeeder — fills an empty database with sample deals.
 * Run with: php artisan migrate --seed   (only on a fresh lab database)
 * Already have a lab database? Add just the module 6 demo users with:
 *     php artisan db:seed --class=AuthLabSeeder
 * …the module 7 trips with:
 *     php artisan db:seed --class=ListLabSeeder
 * …and the module 9 airlines/tags with:
 *     php artisan db:seed --class=RelationshipLabSeeder
 */

namespace Database\Seeders;

use App\Models\Deal;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Fixed sample data so every level shows the same thing on every PC.
        $deals = [
            ['title' => 'Dhaka → Bangkok return', 'price' => 32000, 'active' => true],
            ['title' => 'Dhaka → Kuala Lumpur return', 'price' => 41500, 'active' => true],
            ['title' => 'Dhaka → Dubai return', 'price' => 58000, 'active' => true],
            ['title' => 'Dhaka → Kathmandu return', 'price' => 24500, 'active' => false],
            ['title' => 'Dhaka → Cox\'s Bazar one way', 'price' => 6500, 'active' => true],
        ];

        foreach ($deals as $deal) {
            Deal::create($deal);
        }

        // Module 6: roles, permissions and the 3 demo users
        $this->call(AuthLabSeeder::class);

        // Module 7: 60 trips for the list levels
        $this->call(ListLabSeeder::class);

        // Module 9: airlines, tags, and links from the sample deals to both
        $this->call(RelationshipLabSeeder::class);
    }
}

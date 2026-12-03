<?php

/*
 * DealFactory — makes fake deals for tests and the seeder.
 * Flow: Deal::factory()->create() → fills the columns below → saves a row.
 */

namespace Database\Factories;

use App\Models\Deal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deal>
 */
class DealFactory extends Factory
{
    public function definition(): array
    {
        $to = fake()->randomElement(['Bangkok', 'Kuala Lumpur', 'Dubai', 'Singapore', 'Kathmandu', 'Cox\'s Bazar']);

        return [
            'title' => "Dhaka → {$to} return",
            'price' => fake()->numberBetween(8, 90) * 1000,
            'active' => true,
        ];
    }
}

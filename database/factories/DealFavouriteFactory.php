<?php

/*
 * DealFavouriteFactory (level 100) — makes wishlist rows for tests:
 * DealFavourite::factory()->create() also creates the deal it points at.
 */

namespace Database\Factories;

use App\Models\Deal;
use App\Models\DealFavourite;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DealFavourite> */
class DealFavouriteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'deal_id' => Deal::factory(),
            'note' => fake()->optional()->sentence(3),
        ];
    }
}

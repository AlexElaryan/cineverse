<?php

namespace Database\Factories;

use App\Models\Season;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Season> */
class SeasonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'season_number' => fake()->numberBetween(1, 8),
            'title' => 'Season '.fake()->numberBetween(1, 8),
            'description' => fake()->optional()->paragraph(),
            'poster_url' => null,
            'release_date' => fake()->optional()->date(),
        ];
    }
}

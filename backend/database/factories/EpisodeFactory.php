<?php

namespace Database\Factories;

use App\Models\Episode;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Episode> */
class EpisodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'episode_number' => fake()->numberBetween(1, 12),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'release_date' => fake()->optional()->date(),
            'runtime_minutes' => fake()->numberBetween(20, 75),
            'thumbnail_url' => null,
            'is_published' => true,
            'published_at' => now(),
        ];
    }
}

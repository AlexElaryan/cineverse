<?php

namespace Database\Factories;

use App\Models\WatchHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WatchHistory> */
class WatchHistoryFactory extends Factory
{
    public function definition(): array
    {
        $duration = fake()->numberBetween(600, 7200);

        return [
            'position_seconds' => fake()->numberBetween(0, $duration),
            'duration_seconds' => $duration,
            'completed' => false,
            'last_watched_at' => now(),
        ];
    }
}

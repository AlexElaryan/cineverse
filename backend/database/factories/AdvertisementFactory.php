<?php

namespace Database\Factories;

use App\Models\Advertisement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Advertisement> */
class AdvertisementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'image_url' => null,
            'destination_url' => null,
            'vast_url' => null,
            'priority' => fake()->numberBetween(0, 100),
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
            'is_active' => true,
        ];
    }
}

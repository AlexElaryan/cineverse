<?php

namespace Database\Factories;

use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Review> */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rating' => fake()->randomFloat(1, 1, 10),
            'body' => fake()->optional()->paragraph(),
            'status' => 'pending',
        ];
    }
}

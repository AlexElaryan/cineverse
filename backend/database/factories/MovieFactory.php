<?php

namespace Database\Factories;

use App\Models\Movie;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Movie> */
class MovieFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'title' => rtrim($title, '.'),
            'original_title' => null,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 999),
            'description' => fake()->paragraph(),
            'release_date' => fake()->dateTimeBetween('-30 years', 'now')->format('Y-m-d'),
            'runtime_minutes' => fake()->numberBetween(70, 180),
            'country' => fake()->country(),
            'language' => fake()->languageCode(),
            'director' => fake()->name(),
            'cast' => [fake()->name(), fake()->name(), fake()->name()],
            'rating' => fake()->randomFloat(1, 5, 9.8),
            'poster_url' => null,
            'backdrop_url' => null,
            'trailer_url' => null,
            'is_published' => true,
            'published_at' => now(),
        ];
    }
}

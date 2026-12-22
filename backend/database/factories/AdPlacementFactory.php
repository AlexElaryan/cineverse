<?php

namespace Database\Factories;

use App\Models\AdPlacement;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<AdPlacement> */
class AdPlacementFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'provider' => 'direct',
            'configuration' => null,
            'is_active' => true,
        ];
    }
}

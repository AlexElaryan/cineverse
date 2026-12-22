<?php

namespace Database\Factories;

use App\Models\Movie;
use App\Models\VideoAsset;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VideoAsset> */
class VideoAssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => fake()->unique()->regexify('[a-f0-9]{32}'),
            'name' => fake()->sentence(3),
            'assetable_type' => Movie::class,
            'assetable_id' => Movie::factory(),
            'status' => 'pending',
            'processing_percentage' => 0,
            'playback_ready' => false,
            'subtitles' => [],
            'metadata' => [],
        ];
    }
}

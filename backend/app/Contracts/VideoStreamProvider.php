<?php

namespace App\Contracts;

use App\Models\VideoAsset;

interface VideoStreamProvider
{
    public function playback(VideoAsset $asset): array;

    public function delete(VideoAsset $asset): void;
}

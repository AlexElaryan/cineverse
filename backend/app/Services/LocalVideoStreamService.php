<?php

namespace App\Services;

use App\Contracts\VideoStreamProvider;
use App\Models\VideoAsset;
use Illuminate\Support\Facades\Storage;

class LocalVideoStreamService implements VideoStreamProvider
{
    public function playback(VideoAsset $asset): array
    {
        if (! $asset->local_path || ! Storage::disk($this->disk())->exists($asset->local_path)) {
            abort(404, 'The requested video file is unavailable.');
        }

        return [
            'player_url' => url('/api/v1/videos/'.$asset->id.'/stream'),
            'expires_at' => null,
            'player_type' => 'html5',
        ];
    }

    public function delete(VideoAsset $asset): void
    {
        if ($asset->local_path) {
            Storage::disk($this->disk())->delete($asset->local_path);
        }
    }

    public function disk(): string
    {
        return (string) config('services.video_stream.local_disk', 'video-assets');
    }
}

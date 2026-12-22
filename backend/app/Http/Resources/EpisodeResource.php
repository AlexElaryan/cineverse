<?php

namespace App\Http\Resources;

use App\Support\PublicMediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EpisodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'episode_number' => $this->episode_number,
            'title' => $this->title,
            'description' => $this->description,
            'release_date' => $this->release_date?->toDateString(),
            'duration_minutes' => $this->runtime_minutes,
            'thumbnail_url' => PublicMediaUrl::resolve($this->thumbnail_url),
            'playback_video_id' => $this->whenLoaded('videoAssets', fn () => $this->videoAssets->first()?->id),
            'season_id' => $this->whenLoaded('season', fn () => $this->season?->id),
            'season_number' => $this->whenLoaded('season', fn () => $this->season?->season_number),
            'series_id' => $this->whenLoaded('season', fn () => $this->season?->relationLoaded('series')
                ? $this->season->series?->id
                : null),
            'series_title' => $this->whenLoaded('season', fn () => $this->season?->relationLoaded('series')
                ? $this->season->series?->title
                : null),
        ];
    }
}

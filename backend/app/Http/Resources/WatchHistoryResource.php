<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WatchHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'movie' => new MovieResource($this->whenLoaded('movie')),
            'episode' => new EpisodeResource($this->whenLoaded('episode')),
            'position_seconds' => $this->position_seconds,
            'duration_seconds' => $this->duration_seconds,
            'completed' => $this->completed,
            'last_watched_at' => $this->last_watched_at,
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Support\PublicMediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeasonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'season_number' => $this->season_number,
            'title' => $this->title,
            'description' => $this->description,
            'poster_url' => PublicMediaUrl::resolve($this->poster_url),
            'release_date' => $this->release_date?->toDateString(),
            'episodes' => EpisodeResource::collection($this->whenLoaded('episodes')),
        ];
    }
}

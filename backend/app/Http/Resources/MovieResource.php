<?php

namespace App\Http\Resources;

use App\Support\PublicMediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovieResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'original_title' => $this->original_title,
            'slug' => $this->slug,
            'description' => $this->description,
            'release_date' => $this->release_date?->toDateString(),
            'release_year' => $this->release_date?->year,
            'duration_minutes' => $this->runtime_minutes,
            'country' => $this->country,
            'language' => $this->language,
            'director' => $this->director,
            'cast' => $this->cast,
            'rating' => $this->rating,
            'poster_url' => PublicMediaUrl::resolve($this->poster_url),
            'backdrop_url' => PublicMediaUrl::resolve($this->backdrop_url),
            'trailer_url' => $this->trailer_url,
            'playback_video_id' => $this->whenLoaded('videoAssets', fn () => $this->videoAssets->first()?->id),
            'genres' => GenreResource::collection($this->whenLoaded('genres')),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GenreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'movie_count' => $this->when(isset($this->movies_count), (int) $this->movies_count),
            'series_count' => $this->when(isset($this->series_count), (int) $this->series_count),
        ];
    }
}

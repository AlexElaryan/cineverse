<?php

namespace App\Http\Resources;

use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WatchlistResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $item = $this->watchable;

        return [
            'id' => $this->id,
            'type' => $item instanceof Movie ? 'movie' : 'series',
            'item' => $item instanceof Movie
                ? new MovieResource($item)
                : new SeriesResource($item),
            'created_at' => $this->created_at,
        ];
    }
}

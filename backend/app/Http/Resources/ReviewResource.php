<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'body' => $this->body,
            'status' => $this->status,
            'author' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'reviewable' => $this->whenLoaded('reviewable', fn () => [
                'id' => $this->reviewable->id,
                'type' => class_basename($this->reviewable),
                'title' => $this->reviewable->title,
            ]),
            'created_at' => $this->created_at,
        ];
    }
}

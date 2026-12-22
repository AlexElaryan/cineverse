<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\GenreResource;
use App\Models\Genre;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GenreController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $genres = Genre::query()
            ->where('is_active', true)
            ->withCount(['movies', 'series'])
            ->orderBy('name')
            ->get();

        return GenreResource::collection($genres);
    }

    public function show(Genre $genre): GenreResource
    {
        abort_unless($genre->is_active, 404);

        return new GenreResource($genre->loadCount(['movies', 'series']));
    }
}

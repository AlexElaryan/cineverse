<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MovieResource;
use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MovieController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $readyAssets = fn ($query) => $query->readyForPlayback()
            ->select(['id', 'assetable_id', 'assetable_type'])
            ->latest();
        $query = Movie::query()
            ->where('is_published', true)
            ->with(['genres', 'videoAssets' => $readyAssets]);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('original_title', 'like', "%{$search}%");
            });
        }

        if ($genre = $request->integer('genre')) {
            $query->whereHas('genres', fn ($builder) => $builder->whereKey($genre));
        }

        if ($slug = $request->string('genre_slug')->trim()->toString()) {
            $query->whereHas('genres', fn ($builder) => $builder->where('slug', $slug));
        }

        if ($year = $request->integer('year')) {
            $query->whereYear('release_date', $year);
        }

        if ($country = trim((string) $request->query('country', ''))) {
            $query->where('country', $country);
        }

        $sort = $request->string('sort')->toString();
        $query->when($sort === 'release_date', fn ($builder) => $builder->orderByDesc('release_date'))
            ->when($sort === 'rating', fn ($builder) => $builder->orderByDesc('rating'))
            ->when($sort === 'popularity', fn ($builder) => $builder
                ->withCount('watchHistory')
                ->orderByDesc('watch_history_count'))
            ->when(! in_array($sort, ['release_date', 'rating', 'popularity'], true), fn ($builder) => $builder->latest());

        $perPage = min(max($request->integer('per_page', 12), 1), 50);

        return MovieResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function show(Movie $movie): MovieResource
    {
        abort_unless($movie->is_published, 404);

        return new MovieResource($movie->load([
            'genres',
            'videoAssets' => fn ($query) => $query->readyForPlayback()
                ->select(['id', 'assetable_id', 'assetable_type'])
                ->latest(),
        ]));
    }
}

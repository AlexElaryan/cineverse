<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MovieResource;
use App\Http\Resources\SeriesResource;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $term = trim($validated['q']);
        $limit = min(max($request->integer('limit', 12), 1), 50);

        $movies = Movie::query()
            ->where('is_published', true)
            ->where(function ($query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('original_title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            })
            ->with('genres')
            ->limit($limit)
            ->get();

        $series = Series::query()
            ->where('is_published', true)
            ->where(function ($query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('original_title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            })
            ->with('genres')
            ->limit($limit)
            ->get();

        return response()->json([
            'data' => [
                'movies' => MovieResource::collection($movies),
                'series' => SeriesResource::collection($series),
            ],
            'meta' => [
                'query' => $term,
                'limit' => $limit,
            ],
            'message' => 'Search completed successfully',
        ]);
    }
}

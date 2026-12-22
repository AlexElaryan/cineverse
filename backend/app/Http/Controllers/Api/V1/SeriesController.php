<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EpisodeResource;
use App\Http\Resources\SeasonResource;
use App\Http\Resources\SeriesResource;
use App\Models\Episode;
use App\Models\Season;
use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SeriesController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Series::query()->where('is_published', true)->with(['genres']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('original_title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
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

        $sort = $request->string('sort')->toString();
        $query->when($sort === 'release_date', fn ($builder) => $builder->orderByDesc('release_date'))
            ->when($sort === 'rating', fn ($builder) => $builder->orderByDesc('rating'))
            ->when($sort === 'popularity', fn ($builder) => $builder
                ->withCount('seasons')
                ->orderByDesc('seasons_count'))
            ->when(! in_array($sort, ['release_date', 'rating', 'popularity'], true), fn ($builder) => $builder->latest());

        $perPage = min(max($request->integer('per_page', 12), 1), 50);

        return SeriesResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function show(Series $series): SeriesResource
    {
        abort_unless($series->is_published, 404);

        return new SeriesResource($series->load([
            'genres',
            'seasons' => fn ($query) => $query->orderBy('season_number'),
        ]));
    }

    public function seasons(Series $series): AnonymousResourceCollection
    {
        abort_unless($series->is_published, 404);

        $seasons = $series->seasons()
            ->whereHas('episodes', fn ($query) => $query->where('is_published', true))
            ->orderBy('season_number')
            ->get();

        return SeasonResource::collection($seasons);
    }

    public function episodes(Series $series, Season $season): AnonymousResourceCollection
    {
        abort_unless(
            $series->is_published && $season->series_id === $series->id,
            404,
        );

        $episodes = Episode::query()
            ->where('season_id', $season->id)
            ->where('is_published', true)
            ->with(['season.series', 'videoAssets' => fn ($query) => $query
                ->readyForPlayback()
                ->select(['id', 'assetable_id', 'assetable_type'])
                ->latest()])
            ->orderBy('episode_number')
            ->paginate(min(max(request()->integer('per_page', 50), 1), 100))
            ->withQueryString();

        return EpisodeResource::collection($episodes);
    }
}

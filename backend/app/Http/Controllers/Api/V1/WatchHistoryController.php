<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateWatchHistoryRequest;
use App\Http\Requests\WatchHistoryRequest;
use App\Http\Resources\WatchHistoryResource;
use App\Models\WatchHistory;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class WatchHistoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $history = $request->user()->watchHistory()
            ->with($this->historyRelations())
            ->orderByDesc('last_watched_at')
            ->paginate(min(max($request->integer('per_page', 12), 1), 50))
            ->withQueryString();

        return WatchHistoryResource::collection($history);
    }

    public function store(WatchHistoryRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $attributes = [
            'user_id' => $request->user()->id,
            'movie_id' => $validated['movie_id'] ?? null,
            'episode_id' => $validated['episode_id'] ?? null,
        ];

        $history = WatchHistory::query()->updateOrCreate(
            $attributes,
            [
                'position_seconds' => $validated['position_seconds'],
                'duration_seconds' => $validated['duration_seconds'] ?? null,
                'completed' => $validated['completed'] ?? false,
                'last_watched_at' => now(),
            ],
        );

        $history->load($this->historyRelations());

        return (new WatchHistoryResource($history))
            ->additional(['message' => 'Watch progress saved'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateWatchHistoryRequest $request, WatchHistory $history): JsonResponse
    {
        Gate::authorize('update', $history);

        $history->update(array_merge(
            $request->validated(),
            ['last_watched_at' => now()],
        ));
        $history->load($this->historyRelations());

        return (new WatchHistoryResource($history))
            ->additional(['message' => 'Watch progress updated'])
            ->response();
    }

    public function destroy(Request $request, WatchHistory $history): JsonResponse
    {
        Gate::authorize('delete', $history);
        $history->delete();

        return response()->json([
            'data' => null,
            'message' => 'Watch history removed',
        ]);
    }

    private function historyRelations(): array
    {
        return [
            'movie.genres',
            'movie.videoAssets' => fn (Relation $query) => $query
                ->readyForPlayback()
                ->select(['id', 'assetable_id', 'assetable_type'])
                ->latest(),
            'episode.season.series',
            'episode.videoAssets' => fn (Relation $query) => $query
                ->readyForPlayback()
                ->select(['id', 'assetable_id', 'assetable_type'])
                ->latest(),
        ];
    }
}

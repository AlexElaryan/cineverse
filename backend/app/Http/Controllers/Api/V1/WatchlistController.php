<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\WatchlistRequest;
use App\Http\Resources\WatchlistResource;
use App\Models\Watchlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class WatchlistController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $items = $request->user()->watchlists()
            ->with('watchable')
            ->latest()
            ->paginate(min(max($request->integer('per_page', 12), 1), 50))
            ->withQueryString();

        return WatchlistResource::collection($items);
    }

    public function store(WatchlistRequest $request): JsonResponse
    {
        $watchable = $request->watchable();
        $item = $request->user()->watchlists()->firstOrNew([
            'watchable_type' => $watchable->getMorphClass(),
            'watchable_id' => $watchable->id,
        ]);

        $created = ! $item->exists;
        $item->save();

        $item->load('watchable');

        return (new WatchlistResource($item))
            ->additional(['message' => $created ? 'Added to watchlist' : 'Already in watchlist'])
            ->response()
            ->setStatusCode($created ? 201 : 200);
    }

    public function destroy(Request $request, Watchlist $watchlist): JsonResponse
    {
        Gate::authorize('delete', $watchlist);
        $watchlist->delete();

        return response()->json([
            'data' => null,
            'message' => 'Removed from watchlist',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    public function store(ReviewRequest $request)
    {
        $validated = $request->validated();
        $reviewable = isset($validated['movie_id'])
            ? Movie::query()->findOrFail($validated['movie_id'])
            : Series::query()->findOrFail($validated['series_id']);

        $existing = $reviewable->reviews()->where('user_id', $request->user()->id)->first();
        if ($existing) {
            return response()->json([
                'message' => 'You have already reviewed this title.',
                'errors' => [
                    'reviewable' => ['Duplicate reviews are not allowed.'],
                ],
            ], 422);
        }

        $review = $reviewable->reviews()->create([
            'user_id' => $request->user()->id,
            'rating' => $validated['rating'],
            'body' => $validated['body'] ?? null,
            'status' => 'pending',
        ]);
        $review->load('user');

        return (new ReviewResource($review))
            ->additional(['message' => 'Review submitted successfully'])
            ->response()
            ->setStatusCode(201);
    }

    public function movieReviews(Request $request, Movie $movie): AnonymousResourceCollection
    {
        abort_unless($movie->is_published, 404);

        $reviews = $movie->reviews()
            ->where('status', 'approved')
            ->with('user')
            ->latest()
            ->paginate(min(max($request->integer('per_page', 12), 1), 50));

        return ReviewResource::collection($reviews);
    }

    public function seriesReviews(Request $request, Series $series): AnonymousResourceCollection
    {
        abort_unless($series->is_published, 404);

        $reviews = $series->reviews()
            ->where('status', 'approved')
            ->with('user')
            ->latest()
            ->paginate(min(max($request->integer('per_page', 12), 1), 50));

        return ReviewResource::collection($reviews);
    }
}

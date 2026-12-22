<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\GenreController;
use App\Http\Controllers\Api\V1\MovieController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SeriesController;
use App\Http\Controllers\Api\V1\WatchHistoryController;
use App\Http\Controllers\Api\V1\WatchlistController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'service' => 'cineverse-api',
        'version' => 'v1',
    ]));

    Route::prefix('auth')->middleware(['web', 'throttle:10,1'])->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::prefix('auth')->middleware(['web', 'auth:sanctum'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::patch('/profile', [AuthController::class, 'updateProfile']);
    });

    Route::get('/movies', [MovieController::class, 'index']);
    Route::get('/movies/{movie}', [MovieController::class, 'show']);
    Route::get('/movies/{movie}/reviews', [ReviewController::class, 'movieReviews']);

    Route::get('/series', [SeriesController::class, 'index']);
    Route::get('/series/{series}', [SeriesController::class, 'show']);
    Route::get('/series/{series}/seasons', [SeriesController::class, 'seasons']);
    Route::get('/series/{series}/seasons/{season}/episodes', [SeriesController::class, 'episodes']);
    Route::get('/series/{series}/reviews', [ReviewController::class, 'seriesReviews']);

    Route::get('/genres', [GenreController::class, 'index']);
    Route::get('/genres/{genre}', [GenreController::class, 'show']);

    Route::get('/search', SearchController::class);

    Route::middleware(['web', 'auth:sanctum'])->prefix('user')->group(function (): void {
        Route::get('/watchlist', [WatchlistController::class, 'index']);
        Route::post('/watchlist', [WatchlistController::class, 'store']);
        Route::delete('/watchlist/{watchlist}', [WatchlistController::class, 'destroy']);

        Route::get('/history', [WatchHistoryController::class, 'index']);
        Route::post('/history', [WatchHistoryController::class, 'store']);
        Route::patch('/history/{history}', [WatchHistoryController::class, 'update']);
    });

    Route::middleware(['web', 'auth:sanctum'])->post('/reviews', [ReviewController::class, 'store']);
});

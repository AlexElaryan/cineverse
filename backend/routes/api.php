<?php

use App\Http\Controllers\Api\V1\AdminVideoAssetController;
use App\Http\Controllers\Api\V1\AdvertisementController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CloudflareStreamWebhookController;
use App\Http\Controllers\Api\V1\GenreController;
use App\Http\Controllers\Api\V1\MovieController;
use App\Http\Controllers\Api\V1\PublicSettingsController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SeriesController;
use App\Http\Controllers\Api\V1\VideoPlaybackController;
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
        Route::patch('/password', [AuthController::class, 'changePassword']);
        Route::delete('/account', [AuthController::class, 'deleteAccount']);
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
    Route::get('/settings/public', PublicSettingsController::class);

    Route::get('/advertisements/placement/{placement}', [AdvertisementController::class, 'placement'])
        ->middleware('throttle:120,1');
    Route::post('/advertisements/{advertisement}/impression', [AdvertisementController::class, 'impression'])
        ->middleware(['web', 'throttle:120,1']);
    Route::get('/advertisements/{advertisement}/click', [AdvertisementController::class, 'click'])
        ->middleware(['web', 'throttle:60,1']);

    Route::post('/webhooks/cloudflare/stream', CloudflareStreamWebhookController::class)
        ->middleware('throttle:120,1');

    Route::get('/videos/{videoAsset}/playback', VideoPlaybackController::class)
        ->middleware('throttle:30,1');
    Route::get('/videos/{videoAsset}/stream', [VideoPlaybackController::class, 'stream'])
        ->middleware('throttle:120,1');

    Route::middleware(['web', 'auth:sanctum'])->prefix('admin/video-assets')->group(function (): void {
        Route::get('/content-options', [AdminVideoAssetController::class, 'contentOptions']);
        Route::post('/uploads', [AdminVideoAssetController::class, 'store'])->middleware('throttle:10,1');
        Route::post('/local-uploads', [AdminVideoAssetController::class, 'storeLocal'])->middleware('throttle:10,1');
        Route::get('/{videoAsset}/upload-session', [AdminVideoAssetController::class, 'uploadSession']);
        Route::get('/{videoAsset}/status', [AdminVideoAssetController::class, 'status']);
        Route::post('/{videoAsset}/complete', [AdminVideoAssetController::class, 'complete']);
        Route::post('/{videoAsset}/retry', [AdminVideoAssetController::class, 'retry'])->middleware('throttle:10,1');
        Route::post('/{videoAsset}/refresh', [AdminVideoAssetController::class, 'refresh'])->middleware('throttle:10,1');
        Route::delete('/{videoAsset}', [AdminVideoAssetController::class, 'destroy']);
    });

    Route::middleware(['web', 'auth:sanctum'])->prefix('user')->group(function (): void {
        Route::get('/watchlist', [WatchlistController::class, 'index']);
        Route::post('/watchlist', [WatchlistController::class, 'store']);
        Route::delete('/watchlist/{watchlist}', [WatchlistController::class, 'destroy']);

        Route::get('/history', [WatchHistoryController::class, 'index']);
        Route::post('/history', [WatchHistoryController::class, 'store']);
        Route::patch('/history/{history}', [WatchHistoryController::class, 'update']);
        Route::delete('/history/{history}', [WatchHistoryController::class, 'destroy']);
    });

    Route::middleware(['web', 'auth:sanctum'])->post('/reviews', [ReviewController::class, 'store']);
    Route::middleware(['web', 'auth:sanctum'])->get('/user/reviews', [ReviewController::class, 'userReviews']);
    Route::middleware(['web', 'auth:sanctum'])->patch('/reviews/{review}', [ReviewController::class, 'update']);
    Route::middleware(['web', 'auth:sanctum'])->delete('/reviews/{review}', [ReviewController::class, 'destroy']);
});

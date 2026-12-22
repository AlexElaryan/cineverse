<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\VideoAsset;
use App\Services\VideoStreamProviderResolver;
use App\Support\PublicMediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VideoPlaybackController extends Controller
{
    public function __invoke(VideoAsset $videoAsset, VideoStreamProviderResolver $providers): JsonResponse
    {
        abort_unless($videoAsset->status === 'ready' && $videoAsset->playback_ready, 404);

        $content = $videoAsset->assetable;
        $publicContent = $this->publicContent($content);
        abort_unless($publicContent !== null, 404);

        $playback = $providers->for($videoAsset->provider)->playback($videoAsset);

        return response()->json([
            'data' => [
                'player_url' => $playback['player_url'],
                'expires_at' => $playback['expires_at'],
                'player_type' => $playback['player_type'],
                'duration_seconds' => $videoAsset->duration_seconds,
                'captions' => collect($videoAsset->subtitles ?? [])
                    ->filter(fn ($caption): bool => is_array($caption)
                        && is_string($caption['language'] ?? null)
                        && is_string($caption['label'] ?? null))
                    ->map(fn (array $caption): array => [
                        'language' => $caption['language'],
                        'label' => $caption['label'],
                        'status' => $caption['status'] ?? 'unknown',
                    ])
                    ->values(),
                'content' => $publicContent,
            ],
        ]);
    }

    public function stream(VideoAsset $videoAsset): BinaryFileResponse
    {
        abort_unless($videoAsset->provider === 'local', 404);
        abort_unless($videoAsset->status === 'ready' && $videoAsset->playback_ready, 404);
        abort_unless($this->publicContent($videoAsset->assetable) !== null, 404);

        $disk = (string) config('services.video_stream.local_disk', 'video-assets');
        abort_unless($videoAsset->local_path && Storage::disk($disk)->exists($videoAsset->local_path), 404, 'The requested video file is unavailable.');

        $path = Storage::disk($disk)->path($videoAsset->local_path);
        $response = new BinaryFileResponse($path, 200, [
            'Content-Type' => $videoAsset->mime_type ?: 'application/octet-stream',
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        return $response;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function publicContent(mixed $content): ?array
    {
        if ($content instanceof Movie) {
            if (! $content->is_published) {
                return null;
            }

            return [
                'type' => 'movie',
                'movie_id' => $content->id,
                'id' => $content->id,
                'title' => $content->title,
                'description' => $content->description,
                'poster_url' => PublicMediaUrl::resolve($content->poster_url),
                'backdrop_url' => PublicMediaUrl::resolve($content->backdrop_url),
                'release_date' => $content->release_date?->toDateString(),
            ];
        }

        if ($content instanceof Episode) {
            $content->loadMissing('season.series');
            $season = $content->season;
            $series = $season?->series;

            if (! $content->is_published || ! $season || ! $series?->is_published) {
                return null;
            }

            return [
                'type' => 'episode',
                'episode_id' => $content->id,
                'id' => $content->id,
                'title' => $content->title,
                'description' => $content->description,
                'thumbnail_url' => PublicMediaUrl::resolve($content->thumbnail_url),
                'release_date' => $content->release_date?->toDateString(),
                'episode_number' => $content->episode_number,
                'season_id' => $season->id,
                'season_number' => $season->season_number,
                'series_id' => $series->id,
                'series_title' => $series->title,
                'series_backdrop_url' => PublicMediaUrl::resolve($series->backdrop_url),
            ];
        }

        return null;
    }
}

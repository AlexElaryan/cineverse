<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateStreamUploadRequest;
use App\Http\Requests\LocalVideoUploadRequest;
use App\Http\Requests\RetryStreamUploadRequest;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\VideoAsset;
use App\Services\CloudflareStreamService;
use App\Services\VideoAssetStatusUpdater;
use App\Services\VideoStreamProviderResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminVideoAssetController extends Controller
{
    public function __construct(
        private readonly CloudflareStreamService $cloudflare,
        private readonly VideoAssetStatusUpdater $statusUpdater,
    ) {}

    public function contentOptions(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', VideoAsset::class);

        $validated = Validator::make($request->query(), [
            'type' => ['required', 'in:movie,episode'],
            'q' => ['nullable', 'string', 'max:100'],
        ])->validate();
        $term = trim($validated['q'] ?? '');

        if ($validated['type'] === 'movie') {
            $items = Movie::query()
                ->when($term !== '', fn ($query) => $query->where('title', 'like', "%{$term}%"))
                ->orderBy('title')
                ->limit(30)
                ->get(['id', 'title'])
                ->map(fn (Movie $movie): array => ['id' => $movie->id, 'label' => $movie->title]);
        } else {
            $items = Episode::query()
                ->with('season.series')
                ->when($term !== '', fn ($query) => $query->where('title', 'like', "%{$term}%"))
                ->orderBy('episode_number')
                ->limit(30)
                ->get()
                ->map(fn (Episode $episode): array => [
                    'id' => $episode->id,
                    'label' => sprintf(
                        '%s · S%sE%s — %s',
                        $episode->season?->series?->title ?? 'Series',
                        $episode->season?->season_number ?? '?',
                        $episode->episode_number,
                        $episode->title,
                    ),
                ]);
        }

        return response()->json(['data' => $items->values()]);
    }

    public function store(CreateStreamUploadRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $content = $validated['assetable_type'] === 'movie'
            ? Movie::query()->findOrFail($validated['assetable_id'])
            : Episode::query()->findOrFail($validated['assetable_id']);

        $upload = $this->cloudflare->createTusUpload(
            $validated['name'],
            $validated['file_name'],
            $validated['file_type'],
            (int) $validated['file_size'],
        );

        $asset = DB::transaction(fn (): VideoAsset => $content->videoAssets()->create([
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => $upload['uid'],
            'name' => $validated['name'],
            'status' => 'uploading',
            'playback_ready' => false,
            'upload_url' => $upload['upload_url'],
            'metadata' => [
                'original_file_name' => $validated['file_name'],
                'file_type' => $validated['file_type'],
                'file_size' => (int) $validated['file_size'],
            ],
        ]));

        return response()->json([
            'data' => $this->assetData($asset),
            'upload_url' => $upload['upload_url'],
            'message' => 'Upload session created',
        ], 201);
    }

    public function storeLocal(LocalVideoUploadRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $content = $validated['assetable_type'] === 'movie'
            ? Movie::query()->findOrFail($validated['assetable_id'])
            : Episode::query()->findOrFail($validated['assetable_id']);
        $file = $request->file('file');
        $disk = (string) config('services.video_stream.local_disk', 'video-assets');
        $extension = $file->extension();
        $assetId = (string) Str::uuid();
        $path = $file->storeAs($assetId, $assetId.'.'.$extension, $disk);
        abort_unless(is_string($path) && $path !== '', 500, 'The video file could not be stored.');

        try {
            $asset = DB::transaction(fn (): VideoAsset => $content->videoAssets()->create([
                'provider' => 'local',
                'provider_asset_id' => $assetId,
                'name' => $validated['name'],
                'status' => 'ready',
                'processing_percentage' => 100,
                'playback_ready' => true,
                'processing_completed_at' => now(),
                'last_status_synced_at' => now(),
                'local_path' => $path,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'metadata' => [
                    'stored_disk' => $disk,
                    'sha256' => hash_file('sha256', $file->getRealPath()) ?: null,
                    'original_file_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ],
            ]));
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }

        return response()->json([
            'data' => $this->assetData($asset),
            'message' => 'Local video uploaded',
        ], 201);
    }

    public function uploadSession(VideoAsset $videoAsset): JsonResponse
    {
        Gate::authorize('view', $videoAsset);
        abort_unless($videoAsset->status === 'uploading' && $videoAsset->upload_url, 409, 'No resumable upload session is available.');

        return response()->json([
            'data' => [
                'id' => $videoAsset->id,
                'name' => $videoAsset->name,
                'upload_url' => $videoAsset->upload_url,
                'status' => $videoAsset->status,
                'file_size' => data_get($videoAsset->metadata, 'file_size'),
                'file_name' => data_get($videoAsset->metadata, 'original_file_name'),
            ],
        ]);
    }

    public function status(VideoAsset $videoAsset): JsonResponse
    {
        Gate::authorize('view', $videoAsset);

        return response()->json(['data' => $this->assetData($videoAsset)]);
    }

    public function complete(VideoAsset $videoAsset): JsonResponse
    {
        Gate::authorize('update', $videoAsset);
        abort_unless(in_array($videoAsset->status, ['uploading', 'processing'], true), 409, 'This upload cannot be completed.');

        if ($videoAsset->status === 'uploading') {
            $videoAsset->forceFill([
                'status' => 'processing',
                'upload_url' => null,
            ])->save();
        }

        return response()->json([
            'data' => $this->assetData($videoAsset->refresh()),
            'message' => 'Upload completed; video processing has started',
        ]);
    }

    public function retry(RetryStreamUploadRequest $request, VideoAsset $videoAsset): JsonResponse
    {
        Gate::authorize('create', VideoAsset::class);
        abort_unless(
            $videoAsset->provider === 'cloudflare_stream'
                && in_array($videoAsset->status, ['error', 'pending'], true)
                && $videoAsset->assetable()->exists(),
            409,
            'Only failed uploads with an existing content assignment can be retried.',
        );

        $file = $request->validated();
        $upload = $this->cloudflare->createTusUpload(
            $videoAsset->name ?? $file['file_name'],
            $file['file_name'],
            $file['file_type'],
            (int) $file['file_size'],
        );
        $asset = DB::transaction(fn (): VideoAsset => $videoAsset->assetable->videoAssets()->create([
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => $upload['uid'],
            'name' => $videoAsset->name ?? $file['file_name'],
            'status' => 'uploading',
            'playback_ready' => false,
            'upload_url' => $upload['upload_url'],
            'metadata' => [
                'original_file_name' => $file['file_name'],
                'file_type' => $file['file_type'],
                'file_size' => (int) $file['file_size'],
                'retry_of' => $videoAsset->id,
            ],
        ]));

        return response()->json([
            'data' => $this->assetData($asset),
            'upload_url' => $upload['upload_url'],
            'message' => 'Retry upload session created',
        ], 201);
    }

    public function refresh(VideoAsset $videoAsset): JsonResponse
    {
        Gate::authorize('update', $videoAsset);
        abort_unless($videoAsset->provider === 'cloudflare_stream', 422, 'Only Cloudflare Stream assets can be refreshed.');

        $video = $this->cloudflare->getVideo($videoAsset->provider_asset_id);
        $captions = $this->cloudflare->getCaptions($videoAsset->provider_asset_id);
        $this->statusUpdater->apply($videoAsset, $video, $captions);

        return response()->json([
            'data' => $this->assetData($videoAsset->refresh()),
            'message' => 'Video status refreshed',
        ]);
    }

    public function destroy(VideoAsset $videoAsset): JsonResponse
    {
        Gate::authorize('delete', $videoAsset);
        $content = $videoAsset->assetable;

        abort_if(
            ($content instanceof Movie && $content->is_published)
                || ($content instanceof Episode && $content->is_published && $content->season?->series?->is_published),
            409,
            'Unpublish the assigned content before deleting its video asset.',
        );

        DB::transaction(function () use ($videoAsset): void {
            $lockedAsset = VideoAsset::query()->lockForUpdate()->findOrFail($videoAsset->id);
            app(VideoStreamProviderResolver::class)->for($lockedAsset->provider)->delete($lockedAsset);
            $lockedAsset->delete();
        });

        return response()->json(['data' => null, 'message' => 'Video asset deleted']);
    }

    /**
     * @return array<string, mixed>
     */
    private function assetData(VideoAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'name' => $asset->name,
            'provider' => $asset->provider,
            'provider_asset_id' => $asset->provider_asset_id,
            'status' => $asset->status,
            'processing_percentage' => $asset->processing_percentage,
            'playback_ready' => $asset->playback_ready,
            'duration_seconds' => $asset->duration_seconds,
            'thumbnail_url' => $asset->thumbnail_url,
            'error_details' => $asset->error_details,
            'last_status_synced_at' => $asset->last_status_synced_at,
        ];
    }
}

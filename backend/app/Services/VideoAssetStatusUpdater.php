<?php

namespace App\Services;

use App\Models\VideoAsset;
use Illuminate\Support\Facades\DB;

class VideoAssetStatusUpdater
{
    /**
     * @param  array<string, mixed>  $video
     * @param  array<int, array{language: string, label: string, status: string}>|null  $captions
     */
    public function apply(VideoAsset $asset, array $video, ?array $captions = null): void
    {
        if (($video['uid'] ?? null) !== $asset->provider_asset_id) {
            throw new \InvalidArgumentException('Cloudflare status belongs to a different video asset.');
        }

        $providerStatus = is_array($video['status'] ?? null) ? $video['status'] : [];
        $state = $providerStatus['state'] ?? 'inprogress';
        $providerPercentage = is_numeric($providerStatus['pctComplete'] ?? null)
            ? max(0, min(100, (float) $providerStatus['pctComplete']))
            : null;
        $percentage = $providerPercentage === null ? null : (int) floor($providerPercentage);
        $readyToStream = ($video['readyToStream'] ?? false) === true;
        $isReady = $state === 'ready' && $readyToStream && $providerPercentage !== null && $providerPercentage >= 100;
        $isError = $state === 'error';
        $providerModified = is_string($video['modified'] ?? null) ? $video['modified'] : null;

        DB::transaction(function () use (
            $asset,
            $video,
            $captions,
            $percentage,
            $readyToStream,
            $isReady,
            $isError,
            $providerModified,
        ): void {
            $lockedAsset = VideoAsset::query()->lockForUpdate()->find($asset->id);

            if (! $lockedAsset) {
                return;
            }

            $metadata = $lockedAsset->metadata ?? [];
            $storedModified = data_get($metadata, 'cloudflare.modified');

            if (
                is_string($providerModified)
                && is_string($storedModified)
                && strtotime($providerModified) !== false
                && strtotime($storedModified) !== false
                && strtotime($providerModified) < strtotime($storedModified)
            ) {
                $lockedAsset->forceFill(['last_status_synced_at' => now()])->save();

                return;
            }

            $cloudflareMetadata = [
                'state' => is_string(data_get($video, 'status.state')) ? data_get($video, 'status.state') : 'unknown',
                'ready_to_stream' => $readyToStream,
                'width' => is_numeric(data_get($video, 'input.width')) ? (int) data_get($video, 'input.width') : null,
                'height' => is_numeric(data_get($video, 'input.height')) ? (int) data_get($video, 'input.height') : null,
                'modified' => $providerModified,
            ];

            $lockedAsset->forceFill([
                'status' => $isError ? 'error' : ($isReady ? 'ready' : 'processing'),
                'processing_percentage' => $percentage,
                'playback_ready' => $isReady,
                'duration_seconds' => is_numeric($video['duration'] ?? null)
                    ? (int) ceil((float) $video['duration'])
                    : $lockedAsset->duration_seconds,
                'thumbnail_url' => is_string($video['thumbnail'] ?? null)
                    ? $video['thumbnail']
                    : $lockedAsset->thumbnail_url,
                'processing_completed_at' => $isReady ? now() : null,
                'upload_url' => $isReady || $isError ? null : $lockedAsset->upload_url,
                'error_details' => $isError
                    ? (is_string(data_get($video, 'status.errorReasonText'))
                        ? data_get($video, 'status.errorReasonText')
                        : 'Cloudflare Stream reported a processing error.')
                    : null,
                'metadata' => array_merge($metadata, ['cloudflare' => $cloudflareMetadata]),
                'subtitles' => $captions ?? $lockedAsset->subtitles,
                'last_status_synced_at' => now(),
            ])->save();
        });
    }
}

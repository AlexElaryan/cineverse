<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VideoAsset extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'provider', 'provider_asset_id', 'name', 'assetable_type', 'assetable_id', 'status',
        'processing_percentage', 'playback_ready', 'subtitles', 'metadata', 'error_details',
        'duration_seconds', 'thumbnail_url', 'processing_completed_at', 'last_status_synced_at',
        'upload_url', 'local_path', 'original_filename', 'mime_type', 'file_size',
    ];

    protected $hidden = ['upload_url'];

    protected function casts(): array
    {
        return [
            'subtitles' => 'array',
            'metadata' => 'array',
            'processing_percentage' => 'integer',
            'playback_ready' => 'boolean',
            'processing_completed_at' => 'datetime',
            'last_status_synced_at' => 'datetime',
            'upload_url' => 'encrypted',
            'file_size' => 'integer',
        ];
    }

    public function scopeReadyForPlayback(Builder $query): Builder
    {
        return $query
            ->whereIn('provider', ['cloudflare_stream', 'local'])
            ->where('status', 'ready')
            ->where('playback_ready', true)
            ->whereNotNull('provider_asset_id');
    }

    public function assetable(): MorphTo
    {
        return $this->morphTo();
    }
}

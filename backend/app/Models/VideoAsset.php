<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VideoAsset extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'provider', 'provider_asset_id', 'assetable_type', 'assetable_id', 'status', 'subtitles',
        'duration_seconds', 'thumbnail_url', 'processing_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtitles' => 'array',
            'processing_completed_at' => 'datetime',
        ];
    }

    public function assetable(): MorphTo
    {
        return $this->morphTo();
    }
}

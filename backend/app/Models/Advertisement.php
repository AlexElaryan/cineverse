<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Advertisement extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'ad_placement_id', 'title', 'image_url', 'destination_url', 'vast_url',
        'priority', 'starts_at', 'ends_at', 'is_active',
        'locale_targets', 'impression_limit', 'impressions_count',
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'locale_targets' => 'array',
            'impression_limit' => 'integer',
            'impressions_count' => 'integer',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(AdPlacement::class, 'ad_placement_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AdEvent::class);
    }
}

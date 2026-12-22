<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Movie extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'title', 'original_title', 'slug', 'description', 'release_date',
        'runtime_minutes', 'country', 'language', 'director', 'cast', 'rating',
        'poster_url', 'backdrop_url', 'trailer_url', 'is_published', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'release_date' => 'date',
            'cast' => 'array',
            'rating' => 'decimal:1',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'movie_genre')->withTimestamps();
    }

    public function videoAssets(): MorphMany
    {
        return $this->morphMany(VideoAsset::class, 'assetable');
    }

    public function watchHistory(): HasMany
    {
        return $this->hasMany(WatchHistory::class);
    }

    public function watchlists(): MorphMany
    {
        return $this->morphMany(Watchlist::class, 'watchable');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where(function ($query) use ($value) {
            $query->where('id', $value)->orWhere('slug', $value);
        })->firstOrFail();
    }
}

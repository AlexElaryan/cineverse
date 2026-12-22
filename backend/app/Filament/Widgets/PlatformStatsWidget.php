<?php

namespace App\Filament\Widgets;

use App\Models\AdEvent;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\Season;
use App\Models\Series;
use App\Models\User;
use App\Models\WatchHistory;
use App\Support\AdminAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $watchTimeSeconds = (int) WatchHistory::query()->sum('position_seconds');

        $stats = [
            Stat::make('Registered users', User::query()->count()),
            Stat::make('Movies', Movie::query()->count())
                ->description(Movie::query()->where('is_published', true)->count().' published'),
            Stat::make('TV series', Series::query()->count())
                ->description(Series::query()->where('is_published', true)->count().' published'),
            Stat::make('Seasons', Season::query()->count()),
            Stat::make('Episodes', Episode::query()->count())
                ->description(Episode::query()->where('is_published', true)->count().' published'),
            Stat::make('Watch-history records', WatchHistory::query()->count()),
            Stat::make('Recorded playback progress', round($watchTimeSeconds / 3600, 1).' hours')
                ->description('Sum of saved playhead positions, not cumulative watch time'),
        ];

        if (AdminAccess::isAdmin(auth()->user())) {
            $stats[] = Stat::make('Ad impressions', AdEvent::query()->where('event_type', 'impression')->count());
            $stats[] = Stat::make('Ad clicks', AdEvent::query()->where('event_type', 'click')->count());
        }

        return $stats;
    }
}

<?php

namespace App\Filament\Widgets;

use App\Models\Series;
use App\Models\WatchHistory;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PopularSeriesWidget extends TableWidget
{
    protected static ?string $heading = 'Popular series (unique episode histories)';

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->query(Series::query()
                ->select('series.*')
                ->selectSub(
                    WatchHistory::query()
                        ->selectRaw('COUNT(*)')
                        ->join('episodes', 'watch_history.episode_id', '=', 'episodes.id')
                        ->join('seasons', 'episodes.season_id', '=', 'seasons.id')
                        ->whereColumn('seasons.series_id', 'series.id'),
                    'views_count',
                )
                ->orderByDesc('views_count'))
            ->columns([
                TextColumn::make('title')->searchable()->limit(30),
                TextColumn::make('views_count')->label('Episode views')->sortable(),
                TextColumn::make('rating')->label('Rating')->placeholder('—'),
            ])
            ->defaultPaginationPageOption(5)
            ->paginated([5]);
    }
}

<?php

namespace App\Filament\Widgets;

use App\Models\Movie;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PopularMoviesWidget extends TableWidget
{
    protected static ?string $heading = 'Most watched movies (unique history records)';

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->query(Movie::query()->withCount('watchHistory')->orderByDesc('watch_history_count'))
            ->columns([
                TextColumn::make('title')->searchable()->limit(30),
                TextColumn::make('watch_history_count')->label('Users with history')->sortable(),
            ])
            ->defaultPaginationPageOption(5)
            ->paginated([5]);
    }
}

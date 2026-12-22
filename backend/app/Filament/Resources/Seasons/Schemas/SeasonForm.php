<?php

namespace App\Filament\Resources\Seasons\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SeasonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('series_id')
                    ->relationship('series', 'title')
                    ->required(),
                TextInput::make('season_number')
                    ->required()
                    ->numeric()
                    ->minValue(1),
                TextInput::make('title'),
                Textarea::make('description')
                    ->columnSpanFull(),
                FileUpload::make('poster_url')
                    ->image()
                    ->disk('public')
                    ->directory('series/seasons')
                    ->visibility('public')
                    ->maxSize(5120),
                DatePicker::make('release_date'),
            ]);
    }
}

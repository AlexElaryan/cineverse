<?php

namespace App\Filament\Resources\Genres\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MoviesRelationManager extends RelationManager
{
    protected static string $relationship = 'movies';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('release_date')->date()->sortable(),
                TextColumn::make('rating')->numeric(decimalPlaces: 1),
                IconColumn::make('is_published')->boolean(),
            ]);
    }
}

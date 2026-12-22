<?php

namespace App\Filament\Resources\Genres;

use App\Filament\Resources\Genres\Pages\ManageGenres;
use App\Filament\Resources\Genres\Pages\ViewGenre;
use App\Filament\Resources\Genres\RelationManagers\MoviesRelationManager;
use App\Filament\Resources\Genres\RelationManagers\SeriesRelationManager;
use App\Models\Genre;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GenreResource extends Resource
{
    protected static ?string $model = Genre::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return AdminAccess::isContentManager(auth()->user());
    }

    public static function canCreate(): bool
    {
        return AdminAccess::isContentManager(auth()->user());
    }

    public static function canEdit($record): bool
    {
        return AdminAccess::isContentManager(auth()->user());
    }

    public static function canDelete($record): bool
    {
        return AdminAccess::isAdmin(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(255),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('slug')->searchable(),
            TextColumn::make('movies_count')->counts('movies')->label('Movies')->sortable(),
            TextColumn::make('series_count')->counts('series')->label('Series')->sortable(),
            IconColumn::make('is_active')->boolean(),
        ])->recordActions([
            ViewAction::make(),
            EditAction::make(),
            Action::make('deactivate')
                ->label('Deactivate')
                ->requiresConfirmation()
                ->visible(fn (Genre $record): bool => AdminAccess::isAdmin(auth()->user())
                    && ($record->movies()->exists() || $record->series()->exists()))
                ->action(function (Genre $record): void {
                    abort_unless(AdminAccess::isAdmin(auth()->user()), 403);
                    $record->update(['is_active' => false]);
                }),
            DeleteAction::make()
                ->requiresConfirmation()
                ->before(function (Genre $record): void {
                    abort_unless(AdminAccess::isAdmin(auth()->user()), 403);
                    abort_if($record->movies()->exists() || $record->series()->exists(), 422, 'Associated genres must be deactivated, not deleted.');
                })
                ->visible(fn (Genre $record): bool => AdminAccess::isAdmin(auth()->user())
                    && ! $record->movies()->exists()
                    && ! $record->series()->exists()),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGenres::route('/'),
            'view' => ViewGenre::route('/{record}'),
        ];
    }

    public static function getRelations(): array
    {
        return [MoviesRelationManager::class, SeriesRelationManager::class];
    }
}

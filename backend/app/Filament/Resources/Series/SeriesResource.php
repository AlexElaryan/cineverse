<?php

namespace App\Filament\Resources\Series;

use App\Filament\Resources\Series\Pages\CreateSeries;
use App\Filament\Resources\Series\Pages\EditSeries;
use App\Filament\Resources\Series\Pages\ListSeries;
use App\Filament\Resources\Series\Pages\ViewSeries;
use App\Filament\Resources\Series\RelationManagers\SeasonsRelationManager;
use App\Models\Series;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SeriesResource extends Resource
{
    protected static ?string $model = Series::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 2;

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

    public static function canDeleteAny(): bool
    {
        return AdminAccess::isAdmin(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Series metadata')->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(255),
                TextInput::make('original_title')->maxLength(255),
                TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(255),
                DatePicker::make('release_date'),
                TextInput::make('country')->maxLength(100),
                TextInput::make('language')->maxLength(100),
                TextInput::make('rating')->numeric()->minValue(0)->maxValue(10)->step(0.1),
                TagsInput::make('cast')->placeholder('Add cast member'),
                Select::make('genres')->relationship('genres', 'name')->multiple()->preload()->searchable()->columnSpanFull(),
                Textarea::make('description')->rows(5)->columnSpanFull(),
            ]),
            Section::make('Artwork and links')->columns(2)->schema([
                FileUpload::make('poster_url')->label('Poster')->image()->disk('public')->directory('series/posters')->visibility('public')->maxSize(5120),
                FileUpload::make('backdrop_url')->label('Background image')->image()->disk('public')->directory('series/backdrops')->visibility('public')->maxSize(10240),
                TextInput::make('trailer_url')->url()->maxLength(255)->columnSpanFull(),
            ]),
            Section::make('Publishing')->columns(2)->schema([
                Toggle::make('is_published')->default(false)->live(),
                DateTimePicker::make('published_at')->visible(fn ($get): bool => (bool) $get('is_published')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('seasons')->with('genres'))
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->limit(40),
                TextColumn::make('genres.name')->badge()->separator(','),
                TextColumn::make('release_date')->date()->sortable(),
                TextColumn::make('seasons_count')->label('Seasons')->sortable(),
                TextColumn::make('rating')->numeric(decimalPlaces: 1)->sortable(),
                IconColumn::make('is_published')->boolean()->sortable(),
            ])
            ->filters([
                SelectFilter::make('genre')->relationship('genres', 'name'),
                SelectFilter::make('is_published')->options(['1' => 'Published', '0' => 'Draft']),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->visible(fn () => AdminAccess::isAdmin(auth()->user())),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSeries::route('/'),
            'create' => CreateSeries::route('/create'),
            'view' => ViewSeries::route('/{record}'),
            'edit' => EditSeries::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [SeasonsRelationManager::class];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}

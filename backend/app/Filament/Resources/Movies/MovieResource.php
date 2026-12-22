<?php

namespace App\Filament\Resources\Movies;

use App\Filament\Resources\Movies\Pages\CreateMovie;
use App\Filament\Resources\Movies\Pages\EditMovie;
use App\Filament\Resources\Movies\Pages\ListMovies;
use App\Filament\Resources\Movies\Pages\ViewMovie;
use App\Filament\Resources\Movies\RelationManagers\VideoAssetsRelationManager;
use App\Models\Movie;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\Action;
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

class MovieResource extends Resource
{
    protected static ?string $model = Movie::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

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
            Section::make('Movie metadata')->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(255),
                TextInput::make('original_title')->maxLength(255),
                TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(255),
                DatePicker::make('release_date'),
                TextInput::make('runtime_minutes')->numeric()->minValue(1)->suffix('minutes'),
                TextInput::make('rating')->numeric()->minValue(0)->maxValue(10)->step(0.1),
                TextInput::make('country')->maxLength(100),
                TextInput::make('language')->maxLength(100),
                TextInput::make('director')->maxLength(255),
                TagsInput::make('cast')->placeholder('Add cast member'),
                Select::make('genres')
                    ->relationship('genres', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->columnSpanFull(),
                Textarea::make('description')->rows(5)->columnSpanFull(),
            ]),
            Section::make('Artwork and links')->columns(2)->schema([
                FileUpload::make('poster_url')
                    ->label('Poster')
                    ->image()
                    ->disk('public')
                    ->directory('movies/posters')
                    ->visibility('public')
                    ->maxSize(5120),
                FileUpload::make('backdrop_url')
                    ->label('Background image')
                    ->image()
                    ->disk('public')
                    ->directory('movies/backdrops')
                    ->visibility('public')
                    ->maxSize(10240),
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with('genres'))
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->limit(40),
                TextColumn::make('slug')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('genres.name')->badge()->separator(','),
                TextColumn::make('release_date')->date()->sortable(),
                TextColumn::make('runtime_minutes')->suffix(' min')->sortable(),
                TextColumn::make('rating')->numeric(decimalPlaces: 1)->sortable(),
                IconColumn::make('is_published')->boolean()->sortable(),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('genre')->relationship('genres', 'name'),
                SelectFilter::make('is_published')->options(['1' => 'Published', '0' => 'Draft'])->query(
                    fn (Builder $query, array $data) => $query->when(
                        $data['value'] !== null && $data['value'] !== '',
                        fn (Builder $query) => $query->where('is_published', (bool) $data['value']),
                    ),
                ),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('publish')
                    ->label(fn (Movie $record) => $record->is_published ? 'Unpublish' : 'Publish')
                    ->icon(fn (Movie $record) => $record->is_published ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedEye)
                    ->requiresConfirmation()
                    ->visible(fn () => AdminAccess::isContentManager(auth()->user()))
                    ->action(fn (Movie $record) => $record->update([
                        'is_published' => ! $record->is_published,
                        'published_at' => $record->is_published ? null : now(),
                    ])),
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
            'index' => ListMovies::route('/'),
            'create' => CreateMovie::route('/create'),
            'view' => ViewMovie::route('/{record}'),
            'edit' => EditMovie::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [VideoAssetsRelationManager::class];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}

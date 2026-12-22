<?php

namespace App\Filament\Resources\Episodes;

use App\Filament\Resources\Episodes\Pages\CreateEpisode;
use App\Filament\Resources\Episodes\Pages\EditEpisode;
use App\Filament\Resources\Episodes\Pages\ListEpisodes;
use App\Filament\Resources\Episodes\Pages\ViewEpisode;
use App\Filament\Resources\Episodes\RelationManagers\VideoAssetsRelationManager;
use App\Models\Episode;
use App\Models\Season;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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

class EpisodeResource extends Resource
{
    protected static ?string $model = Episode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 5;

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
            Section::make('Episode')->columns(2)->schema([
                Select::make('season_id')
                    ->relationship('season', 'title')
                    ->getOptionLabelFromRecordUsing(fn (Season $record) => ($record->series?->title ?? 'Series').' — Season '.$record->season_number)
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('episode_number')->numeric()->minValue(1)->required(),
                TextInput::make('title')->required()->maxLength(255),
                DatePicker::make('release_date'),
                TextInput::make('runtime_minutes')->numeric()->minValue(1)->suffix('minutes'),
                FileUpload::make('thumbnail_url')->image()->disk('public')->directory('series/episodes')->visibility('public')->maxSize(5120),
                Textarea::make('description')->rows(5)->columnSpanFull(),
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with('season.series'))
            ->columns([
                TextColumn::make('season.series.title')->label('Series')->searchable(),
                TextColumn::make('season.season_number')->label('Season')->sortable(),
                TextColumn::make('episode_number')->numeric()->sortable(),
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('release_date')->date()->sortable(),
                TextColumn::make('runtime_minutes')->suffix(' min'),
                IconColumn::make('is_published')->boolean()->sortable(),
            ])
            ->filters([
                SelectFilter::make('season')->relationship('season', 'title'),
                SelectFilter::make('is_published')->options(['1' => 'Published', '0' => 'Draft']),
                TrashedFilter::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [VideoAssetsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEpisodes::route('/'),
            'create' => CreateEpisode::route('/create'),
            'view' => ViewEpisode::route('/{record}'),
            'edit' => EditEpisode::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}

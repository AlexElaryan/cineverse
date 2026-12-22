<?php

namespace App\Filament\Resources\VideoAssets;

use App\Filament\Resources\VideoAssets\Pages\ManageVideoAssets;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\VideoAsset;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

class VideoAssetResource extends Resource
{
    protected static ?string $model = VideoAsset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Media';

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
            Section::make('Provider asset metadata')->columns(2)->schema([
                Select::make('provider')
                    ->options(['cloudflare_stream' => 'Cloudflare Stream', 'other' => 'Other provider'])
                    ->required()
                    ->default('cloudflare_stream'),
                TextInput::make('provider_asset_id')->required()->maxLength(255),
                Select::make('status')->options([
                    'pending' => 'Pending',
                    'processing' => 'Processing',
                    'ready' => 'Ready',
                    'error' => 'Error',
                ])->required()->default('pending'),
                TextInput::make('duration_seconds')->numeric()->minValue(0),
                TextInput::make('thumbnail_url')->url()->maxLength(255),
                DateTimePicker::make('processing_completed_at'),
                Select::make('assetable_type')
                    ->label('Attached content type')
                    ->options([Movie::class => 'Movie', Episode::class => 'Episode'])
                    ->required()
                    ->rules([Rule::in([Movie::class, Episode::class])])
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('assetable_id', null)),
                Select::make('assetable_id')
                    ->label('Attached content')
                    ->searchable()
                    ->required()
                    ->getSearchResultsUsing(fn (string $search, Get $get): array => self::searchContentOptions($get('assetable_type'), $search))
                    ->getOptionLabelUsing(fn ($value, Get $get): ?string => self::contentOptionLabel($get('assetable_type'), (string) $value))
                    ->rules(fn (Get $get): array => [
                        Rule::exists($get('assetable_type') === Movie::class ? 'movies' : 'episodes', 'id'),
                    ]),
                KeyValue::make('subtitles')->keyLabel('Language')->valueLabel('Subtitle URL')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('assetable'))
            ->columns([
                TextColumn::make('provider')->badge(),
                TextColumn::make('provider_asset_id')->label('Provider ID')->searchable(),
                TextColumn::make('assetable_type')->formatStateUsing(fn ($state) => class_basename($state))->label('Content'),
                TextColumn::make('assetable.title')->label('Assigned title')->placeholder('Unassigned'),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'ready' => 'success',
                    'error' => 'danger',
                    'processing' => 'warning',
                    default => 'gray',
                }),
                TextColumn::make('duration_seconds')->label('Duration (sec)')->numeric()->sortable(),
                TextColumn::make('processing_completed_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending', 'processing' => 'Processing', 'ready' => 'Ready', 'error' => 'Error',
                ]),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVideoAssets::route('/')];
    }

    private static function searchContentOptions(?string $type, string $search): array
    {
        if ($type === Movie::class) {
            return Movie::query()
                ->where('title', 'like', "%{$search}%")
                ->orderBy('title')
                ->limit(50)
                ->pluck('title', 'id')
                ->all();
        }

        if ($type === Episode::class) {
            return Episode::query()
                ->with('season.series')
                ->where('title', 'like', "%{$search}%")
                ->orderBy('episode_number')
                ->limit(50)
                ->get()
                ->mapWithKeys(fn (Episode $episode): array => [
                    $episode->id => self::episodeOptionLabel($episode),
                ])
                ->all();
        }

        return [];
    }

    private static function contentOptionLabel(?string $type, string $id): ?string
    {
        if ($type === Movie::class) {
            return Movie::query()->whereKey($id)->value('title');
        }

        if ($type === Episode::class) {
            $episode = Episode::query()->with('season.series')->find($id);

            return $episode ? self::episodeOptionLabel($episode) : null;
        }

        return null;
    }

    private static function episodeOptionLabel(Episode $episode): string
    {
        $seriesTitle = $episode->season?->series?->title ?? 'Series';

        return "{$seriesTitle} · S{$episode->season?->season_number}E{$episode->episode_number} — {$episode->title}";
    }
}

<?php

namespace App\Filament\Resources\VideoAssets;

use App\Filament\Resources\VideoAssets\Pages\ManageVideoAssets;
use App\Filament\Resources\VideoAssets\Pages\UploadStreamVideo;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\VideoAsset;
use App\Services\CloudflareStreamService;
use App\Services\LocalVideoStreamService;
use App\Services\VideoAssetStatusUpdater;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
        return AdminAccess::isSuperAdmin(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Provider asset metadata')->columns(2)->schema([
                TextInput::make('name')->maxLength(255),
                Select::make('provider')
                    ->options(['cloudflare_stream' => 'Cloudflare Stream', 'local' => 'Private local storage', 'other' => 'Other provider'])
                    ->required()
                    ->default('cloudflare_stream')
                    ->disabled(),
                TextInput::make('provider_asset_id')->required()->maxLength(255)->disabled(),
                Select::make('status')->options([
                    'pending' => 'Pending',
                    'uploading' => 'Uploading',
                    'processing' => 'Processing',
                    'ready' => 'Ready',
                    'error' => 'Error',
                ])->required()->default('pending')->disabled(),
                TextInput::make('processing_percentage')->numeric()->minValue(0)->maxValue(100)->disabled(),
                Toggle::make('playback_ready')->disabled(),
                TextInput::make('duration_seconds')->numeric()->minValue(0)->disabled(),
                TextInput::make('thumbnail_url')->url()->maxLength(255),
                DateTimePicker::make('processing_completed_at')->disabled(),
                DateTimePicker::make('last_status_synced_at')->disabled(),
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
                KeyValue::make('subtitles')->keyLabel('Language')->valueLabel('Cloudflare caption metadata')->disabled()->columnSpanFull(),
                Textarea::make('error_details')->rows(3)->disabled()->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('assetable'))
            ->columns([
                TextColumn::make('name')->searchable()->placeholder('Untitled upload'),
                TextColumn::make('provider')->badge(),
                TextColumn::make('provider_asset_id')->label('Provider ID')->searchable(),
                TextColumn::make('assetable_type')->formatStateUsing(fn ($state) => class_basename($state))->label('Content'),
                TextColumn::make('assetable.title')->label('Assigned title')->placeholder('Unassigned'),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'ready' => 'success',
                    'error' => 'danger',
                    'processing' => 'warning',
                    'uploading' => 'info',
                    default => 'gray',
                }),
                TextColumn::make('processing_percentage')->label('Processing')->suffix('%')->placeholder('—')->sortable(),
                TextColumn::make('playback_ready')->label('Playback')->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Ready' : 'Unavailable')
                    ->color(fn (bool $state) => $state ? 'success' : 'gray'),
                TextColumn::make('duration_seconds')->label('Duration (sec)')->numeric()->sortable(),
                TextColumn::make('processing_completed_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending', 'uploading' => 'Uploading', 'processing' => 'Processing', 'ready' => 'Ready', 'error' => 'Error',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('refresh_status')
                    ->label('Sync status')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (VideoAsset $record): bool => $record->provider === 'cloudflare_stream'
                        && AdminAccess::isContentManager(auth()->user()))
                    ->action(function (VideoAsset $record): void {
                        Gate::authorize('update', $record);
                        abort_unless($record->provider === 'cloudflare_stream', 422);

                        $cloudflare = app(CloudflareStreamService::class);
                        app(VideoAssetStatusUpdater::class)->apply(
                            $record,
                            $cloudflare->getVideo($record->provider_asset_id),
                            $cloudflare->getCaptions($record->provider_asset_id),
                        );

                        Notification::make()->title('Video status refreshed')->success()->send();
                    }),
                Action::make('delete_remote')
                    ->label(fn (VideoAsset $record): string => $record->provider === 'local'
                        ? 'Delete local file'
                        : 'Delete from Stream')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('This permanently deletes the provider or local video file and soft-deletes this asset record.')
                    ->visible(fn () => AdminAccess::isSuperAdmin(auth()->user()))
                    ->action(function (VideoAsset $record): void {
                        Gate::authorize('delete', $record);
                        $content = $record->assetable;
                        if ($content instanceof Episode) {
                            $content->loadMissing('season.series');
                        }

                        abort_if(
                            ($content instanceof Movie && $content->is_published)
                                || ($content instanceof Episode && $content->is_published && $content->season?->series?->is_published),
                            409,
                            'Unpublish the assigned content before deleting its video asset.',
                        );

                        DB::transaction(function () use ($record): void {
                            $asset = VideoAsset::query()->lockForUpdate()->findOrFail($record->id);
                            if ($asset->provider === 'cloudflare_stream') {
                                app(CloudflareStreamService::class)->deleteVideo($asset->provider_asset_id);
                            } elseif ($asset->provider === 'local') {
                                app(LocalVideoStreamService::class)->delete($asset);
                            }
                            $asset->delete();
                        });

                        Notification::make()->title('Video asset deleted')->success()->send();
                    }),
                Action::make('retry_upload')
                    ->label('Retry upload')
                    ->icon('heroicon-o-arrow-path')
                    ->url(fn (VideoAsset $record): string => UploadStreamVideo::getUrl(['retry' => $record->id]))
                    ->visible(fn (VideoAsset $record): bool => $record->status === 'error'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVideoAssets::route('/'),
            'upload' => UploadStreamVideo::route('/upload'),
        ];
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

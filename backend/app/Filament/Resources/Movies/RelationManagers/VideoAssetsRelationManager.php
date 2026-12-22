<?php

namespace App\Filament\Resources\Movies\RelationManagers;

use App\Filament\Resources\VideoAssets\Pages\UploadStreamVideo;
use App\Support\AdminAccess;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VideoAssetsRelationManager extends RelationManager
{
    protected static string $relationship = 'videoAssets';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('provider')->options([
                'cloudflare_stream' => 'Cloudflare Stream',
                'other' => 'Other provider',
            ])->required()->default('cloudflare_stream')->disabled(),
            TextInput::make('provider_asset_id')->required()->maxLength(255)->disabled(),
            Select::make('status')->options([
                'pending' => 'Pending',
                'uploading' => 'Uploading',
                'processing' => 'Processing',
                'ready' => 'Ready',
                'error' => 'Error',
            ])->required()->default('pending')->disabled(),
            TextInput::make('processing_percentage')->numeric()->minValue(0)->maxValue(100)->disabled(),
            TextInput::make('duration_seconds')->numeric()->minValue(0)->disabled(),
            TextInput::make('thumbnail_url')->url(),
            DateTimePicker::make('processing_completed_at')->disabled(),
            KeyValue::make('subtitles')->keyLabel('Language')->valueLabel('Cloudflare caption metadata')->disabled()->columnSpanFull(),
        ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('provider'),
            TextEntry::make('provider_asset_id'),
            TextEntry::make('status')->badge(),
            TextEntry::make('processing_percentage')->suffix('%'),
            TextEntry::make('duration_seconds')->numeric(),
            TextEntry::make('processing_completed_at')->dateTime(),
            TextEntry::make('subtitles')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('provider_asset_id')
            ->columns([
                TextColumn::make('provider')->badge(),
                TextColumn::make('provider_asset_id')->label('Provider ID')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('duration_seconds')->suffix(' sec')->sortable(),
                TextColumn::make('processing_completed_at')->dateTime()->sortable(),
            ])
            ->headerActions([
                Action::make('upload')
                    ->label('Upload video')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->url(UploadStreamVideo::getUrl())
                    ->visible(fn () => AdminAccess::isContentManager(auth()->user())),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->visible(fn () => AdminAccess::isContentManager(auth()->user())),
            ]);
    }
}

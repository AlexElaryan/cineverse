<?php

namespace App\Filament\Resources\Movies\RelationManagers;

use App\Support\AdminAccess;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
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
            ])->required()->default('cloudflare_stream'),
            TextInput::make('provider_asset_id')->required()->maxLength(255),
            Select::make('status')->options([
                'pending' => 'Pending',
                'processing' => 'Processing',
                'ready' => 'Ready',
                'error' => 'Error',
            ])->required()->default('pending'),
            TextInput::make('duration_seconds')->numeric()->minValue(0),
            TextInput::make('thumbnail_url')->url(),
            DateTimePicker::make('processing_completed_at'),
            KeyValue::make('subtitles')->keyLabel('Language')->valueLabel('Subtitle URL')->columnSpanFull(),
        ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('provider'),
            TextEntry::make('provider_asset_id'),
            TextEntry::make('status')->badge(),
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
                CreateAction::make()->visible(fn () => AdminAccess::isContentManager(auth()->user())),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->visible(fn () => AdminAccess::isContentManager(auth()->user())),
                DeleteAction::make()->visible(fn () => AdminAccess::isAdmin(auth()->user())),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->visible(fn () => AdminAccess::isAdmin(auth()->user())),
                ]),
            ]);
    }
}

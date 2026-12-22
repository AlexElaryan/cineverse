<?php

namespace App\Filament\Resources\Advertisements;

use App\Filament\Resources\Advertisements\Pages\ManageAdvertisements;
use App\Models\Advertisement;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AdvertisementResource extends Resource
{
    protected static ?string $model = Advertisement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Advertising';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return AdminAccess::isAdmin(auth()->user());
    }

    public static function canCreate(): bool
    {
        return AdminAccess::isAdmin(auth()->user());
    }

    public static function canEdit($record): bool
    {
        return AdminAccess::isAdmin(auth()->user());
    }

    public static function canDelete($record): bool
    {
        return AdminAccess::isAdmin(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Campaign')->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(255),
                Select::make('ad_placement_id')->relationship('placement', 'name')->required()->searchable()->preload(),
                FileUpload::make('image_url')->label('Banner image')->image()->disk('public')->directory('advertisements')->visibility('public')->maxSize(5120),
                TextInput::make('destination_url')->url()->maxLength(255),
                TextInput::make('vast_url')->url()->label('VAST tag URL')->maxLength(255)->columnSpanFull(),
                TextInput::make('priority')->numeric()->minValue(0)->default(0)->required(),
                TagsInput::make('locale_targets')->placeholder('en, ru, hy')->helperText('Leave empty for all supported locales'),
                TextInput::make('impression_limit')->numeric()->minValue(1)->nullable()->helperText('Optional total direct-impression limit'),
                DateTimePicker::make('starts_at'),
                DateTimePicker::make('ends_at')->afterOrEqual('starts_at'),
                Toggle::make('is_active')->default(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('placement')->withCount([
                'events as impressions_count' => fn ($query) => $query->where('event_type', 'impression'),
                'events as clicks_count' => fn ($query) => $query->where('event_type', 'click'),
            ]))
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('placement.name')->label('Placement')->sortable(),
                TextColumn::make('priority')->sortable(),
                TextColumn::make('starts_at')->dateTime()->sortable(),
                TextColumn::make('ends_at')->dateTime()->sortable(),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('impressions_count')->label('Impressions')->sortable(),
                TextColumn::make('clicks_count')->label('Clicks')->sortable(),
            ])
            ->filters([
                SelectFilter::make('placement')->relationship('placement', 'name'),
                SelectFilter::make('is_active')->options(['1' => 'Active', '0' => 'Inactive']),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), DeleteAction::make()->requiresConfirmation()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAdvertisements::route('/')];
    }
}

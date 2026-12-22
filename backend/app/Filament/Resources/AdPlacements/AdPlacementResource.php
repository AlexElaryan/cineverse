<?php

namespace App\Filament\Resources\AdPlacements;

use App\Filament\Resources\AdPlacements\Pages\ManageAdPlacements;
use App\Models\AdPlacement;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AdPlacementResource extends Resource
{
    protected static ?string $model = AdPlacement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Advertising';

    protected static ?int $navigationSort = 2;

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
        return AdminAccess::isSuperAdmin(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Placement settings')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(255),
                Select::make('provider')->options([
                    'direct' => 'Direct campaign',
                    'adsense' => 'Google AdSense',
                    'ima' => 'Google IMA / VAST',
                ])->required()->default('direct'),
                Toggle::make('is_active')->default(true),
                KeyValue::make('configuration')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->withCount('advertisements'))->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('slug')->searchable(),
            TextColumn::make('provider')->badge(),
            TextColumn::make('advertisements_count')->counts('advertisements')->label('Campaigns'),
            IconColumn::make('is_active')->boolean(),
        ])->recordActions([EditAction::make(), DeleteAction::make()->requiresConfirmation()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAdPlacements::route('/')];
    }
}

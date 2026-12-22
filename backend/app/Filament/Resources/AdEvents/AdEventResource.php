<?php

namespace App\Filament\Resources\AdEvents;

use App\Filament\Resources\AdEvents\Pages\ManageAdEvents;
use App\Models\AdEvent;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AdEventResource extends Resource
{
    protected static ?string $model = AdEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Advertising';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return AdminAccess::isAdmin(auth()->user());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('advertisement.title')->label('Campaign')->placeholder('Deleted campaign'),
            TextEntry::make('placement.name')->label('Placement')->placeholder('-'),
            TextEntry::make('event_type')->badge(),
            TextEntry::make('occurred_at')->dateTime(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['advertisement', 'placement']))
            ->columns([
                TextColumn::make('event_type')->badge()->sortable(),
                TextColumn::make('advertisement.title')->label('Campaign')->placeholder('Deleted campaign')->searchable(),
                TextColumn::make('placement.name')->label('Placement')->placeholder('-'),
                TextColumn::make('occurred_at')->dateTime()->sortable(),
            ])
            ->filters([SelectFilter::make('event_type')->options([
                'impression' => 'Impression',
                'click' => 'Click',
            ])])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAdEvents::route('/')];
    }
}

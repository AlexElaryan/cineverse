<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Models\Review;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Community';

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
        return AdminAccess::isAdmin(auth()->user());
    }

    public static function canDelete($record): bool
    {
        return AdminAccess::isSuperAdmin(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Review moderation')->schema([
                Select::make('status')->options([
                    'pending' => 'Pending',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                ])->required(),
                Textarea::make('body')->rows(6)->disabled()->dehydrated(false)->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('user.name')->label('Author'),
            TextEntry::make('reviewable.title')
                ->label('Title')
                ->formatStateUsing(fn ($state, Review $record) => $state ?? class_basename($record->reviewable_type)),
            TextEntry::make('rating')->numeric(decimalPlaces: 1),
            TextEntry::make('status')->badge(),
            TextEntry::make('body')->columnSpanFull(),
            TextEntry::make('created_at')->dateTime(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'reviewable']))
            ->columns([
                TextColumn::make('user.name')->label('Author')->searchable(),
                TextColumn::make('reviewable.title')->label('Title')
                    ->formatStateUsing(fn ($state, Review $record) => $state ?? class_basename($record->reviewable_type)),
                TextColumn::make('reviewable_type')->label('Type')->formatStateUsing(fn ($state) => class_basename($state)),
                TextColumn::make('body')->limit(50)->searchable(),
                TextColumn::make('rating')->numeric(decimalPlaces: 1)->sortable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected',
                ]),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()->requiresConfirmation(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReviews::route('/')];
    }
}

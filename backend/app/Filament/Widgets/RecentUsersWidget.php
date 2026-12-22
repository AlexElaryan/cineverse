<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Support\AdminAccess;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentUsersWidget extends TableWidget
{
    protected static ?string $heading = 'Recent registrations';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return AdminAccess::isAdmin(auth()->user());
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(User::query()->latest())
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('created_at')->label('Registered')->dateTime()->sortable(),
            ])
            ->defaultPaginationPageOption(5)
            ->paginated([5]);
    }
}

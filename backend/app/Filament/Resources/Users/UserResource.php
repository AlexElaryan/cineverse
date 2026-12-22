<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Gate;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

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
        return Gate::allows('update', $record);
    }

    public static function canDelete($record): bool
    {
        return Gate::allows('delete', $record);
    }

    public static function canRestore($record): bool
    {
        return Gate::allows('restore', $record);
    }

    public static function form(Schema $schema): Schema
    {
        $actor = auth()->user();

        return $schema->components([
            Section::make('Account')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->unique(ignoreRecord: true)->maxLength(255),
                TextInput::make('password')
                    ->password()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->minLength(8)
                    ->helperText('Leave blank when editing to keep the current password.'),
                DateTimePicker::make('email_verified_at')->label('Email verified at'),
            ]),
            Section::make('Roles and permissions')->schema([
                Select::make('roles')
                    ->relationship(
                        'roles',
                        'name',
                        fn (Builder $query): Builder => AdminAccess::isSuperAdmin(auth()->user())
                            ? $query
                            : $query->whereIn('slug', ['customer', 'content-manager']),
                    )
                    ->multiple()
                    ->preload()
                    ->required()
                    ->disabled(fn (?User $record): bool => $record?->is($actor) ?? false)
                    ->dehydrated(fn (?User $record): bool => ! ($record?->is($actor) ?? false))
                    ->helperText('Your own role assignment cannot be changed here.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('roles'))
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('roles.name')->badge()->separator(',')->label('Roles'),
                TextColumn::make('created_at')->dateTime()->sortable()->label('Registered'),
                TextColumn::make('deleted_at')->dateTime()->label('Deactivated')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('role')->relationship('roles', 'name'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => Gate::allows('delete', $record)),
                RestoreAction::make()
                    ->visible(fn (User $record): bool => $record->trashed() && Gate::allows('restore', $record)),
            ])
            ->toolbarActions([BulkActionGroup::make([])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}

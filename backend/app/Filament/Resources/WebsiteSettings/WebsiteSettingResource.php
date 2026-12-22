<?php

namespace App\Filament\Resources\WebsiteSettings;

use App\Filament\Resources\WebsiteSettings\Pages\ManageWebsiteSettings;
use App\Models\WebsiteSetting;
use App\Support\AdminAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WebsiteSettingResource extends Resource
{
    protected static ?string $model = WebsiteSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    public static function canViewAny(): bool
    {
        return AdminAccess::isSuperAdmin(auth()->user());
    }

    public static function canCreate(): bool
    {
        return AdminAccess::isSuperAdmin(auth()->user());
    }

    public static function canEdit($record): bool
    {
        return AdminAccess::isSuperAdmin(auth()->user());
    }

    public static function canDelete($record): bool
    {
        return AdminAccess::isSuperAdmin(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Website setting')->schema([
                TextInput::make('key')->required()->maxLength(255)->disabledOn('edit')->unique(ignoreRecord: true),
                Select::make('type')->options([
                    'string' => 'Text',
                    'boolean' => 'Boolean',
                    'json' => 'JSON',
                    'url' => 'URL',
                ])->required()->default('string'),
                Textarea::make('value')->rows(5)->helperText('JSON values must be entered as valid JSON.')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('key')->searchable()->sortable(),
            TextColumn::make('type')->badge(),
            TextColumn::make('value')->limit(80)->toggleable(),
            TextColumn::make('updated_at')->dateTime()->sortable(),
        ])->recordActions([
            ViewAction::make(),
            EditAction::make(),
            DeleteAction::make()->requiresConfirmation(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWebsiteSettings::route('/')];
    }
}

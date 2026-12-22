<?php

namespace App\Filament\Resources\VideoAssets\Pages;

use App\Filament\Resources\VideoAssets\VideoAssetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVideoAssets extends ManageRecords
{
    protected static string $resource = VideoAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

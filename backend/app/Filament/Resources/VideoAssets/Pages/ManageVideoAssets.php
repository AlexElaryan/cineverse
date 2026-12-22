<?php

namespace App\Filament\Resources\VideoAssets\Pages;

use App\Filament\Resources\VideoAssets\VideoAssetResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManageVideoAssets extends ManageRecords
{
    protected static string $resource = VideoAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')
                ->label('Upload video')
                ->icon('heroicon-o-arrow-up-tray')
                ->url(UploadStreamVideo::getUrl()),
        ];
    }
}

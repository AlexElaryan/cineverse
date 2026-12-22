<?php

namespace App\Filament\Resources\VideoAssets\Pages;

use App\Filament\Resources\VideoAssets\VideoAssetResource;
use App\Models\VideoAsset;
use App\Support\AdminAccess;
use Filament\Resources\Pages\Page;

class UploadStreamVideo extends Page
{
    protected static string $resource = VideoAssetResource::class;

    protected string $view = 'filament.resources.video-assets.pages.upload-stream-video';

    public static function canAccess(array $parameters = []): bool
    {
        return AdminAccess::isContentManager(auth()->user());
    }

    protected function getViewData(): array
    {
        return [
            'uploadSessions' => VideoAsset::query()
                ->where(function ($query): void {
                    $query->where('status', 'error')
                        ->orWhere(fn ($query) => $query
                            ->where('status', 'uploading')
                            ->whereNotNull('upload_url'));
                })
                ->with('assetable')
                ->latest()
                ->limit(20)
                ->get(),
        ];
    }
}

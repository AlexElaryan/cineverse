<?php

namespace App\Services;

use App\Contracts\VideoStreamProvider;
use App\Exceptions\CloudflareStreamException;

class VideoStreamProviderResolver
{
    public function for(string $provider): VideoStreamProvider
    {
        return match ($provider) {
            'local' => app(LocalVideoStreamService::class),
            'cloudflare_stream' => app(CloudflareStreamService::class),
            default => throw new CloudflareStreamException('The video provider is unsupported.', 422),
        };
    }

    public function configuredDriver(): string
    {
        $driver = (string) config('services.video_stream.driver', 'local');

        return in_array($driver, ['local', 'cloudflare'], true) ? $driver : 'local';
    }
}

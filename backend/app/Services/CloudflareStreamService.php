<?php

namespace App\Services;

use App\Contracts\VideoStreamProvider;
use App\Exceptions\CloudflareStreamException;
use App\Models\VideoAsset;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CloudflareStreamService implements VideoStreamProvider
{
    public function playback(VideoAsset $asset): array
    {
        $this->assertPlaybackConfigured();
        $token = $this->createSignedToken($asset->provider_asset_id);

        return [
            'player_url' => $this->playerUrl($token),
            'expires_at' => now()->addHour()->toIso8601String(),
            'player_type' => 'cloudflare',
        ];
    }

    public function delete(VideoAsset $asset): void
    {
        $this->deleteVideo($asset->provider_asset_id);
    }

    /**
     * @return array{uid: string, upload_url: string}
     */
    public function createTusUpload(string $name, string $fileName, string $fileType, int $fileSize): array
    {
        $this->ensureApiConfigured();

        try {
            $response = $this->request()
                ->withHeaders([
                    'Tus-Resumable' => '1.0.0',
                    'Upload-Length' => (string) $fileSize,
                    'Upload-Metadata' => implode(',', [
                        'name '.base64_encode($name),
                        'filename '.base64_encode($fileName),
                        'filetype '.base64_encode($fileType),
                        'maxDurationSeconds '.base64_encode((string) config('services.cloudflare.stream.max_duration_seconds')),
                        'requiresignedurls',
                    ]),
                ])
                ->post($this->streamEndpoint().'?direct_user=true');
        } catch (ConnectionException $exception) {
            Log::warning('Cloudflare Stream connection failed.', ['operation' => 'create_tus_upload']);
            throw new CloudflareStreamException(
                'Cloudflare Stream is temporarily unavailable.',
                502,
                $exception,
            );
        }

        if (! $response->successful()) {
            $this->logProviderFailure('create_tus_upload', $response);
            throw new CloudflareStreamException('Cloudflare Stream could not create an upload session.');
        }

        $uploadUrl = $response->header('Location');
        $uid = $response->header('stream-media-id');
        $uploadHost = is_string($uploadUrl) ? parse_url($uploadUrl, PHP_URL_HOST) : null;

        if (
            ! is_string($uploadUrl)
            || ! filter_var($uploadUrl, FILTER_VALIDATE_URL)
            || $uploadHost !== 'upload.videodelivery.net'
            || ! is_string($uid)
            || ! preg_match('/^[A-Za-z0-9_-]{8,128}$/', $uid)
        ) {
            Log::warning('Cloudflare Stream returned an invalid TUS upload response.');
            throw new CloudflareStreamException('Cloudflare Stream returned an invalid upload session.');
        }

        return ['uid' => $uid, 'upload_url' => $uploadUrl];
    }

    /**
     * @return array<string, mixed>
     */
    public function getVideo(string $uid): array
    {
        $response = $this->apiRequest('get_video', 'get', $this->videoEndpoint($uid));
        $result = $response->json('result');

        if (! is_array($result) || ($result['uid'] ?? null) !== $uid) {
            Log::warning('Cloudflare Stream returned an invalid video status response.');
            throw new CloudflareStreamException('Cloudflare Stream returned an invalid video status.');
        }

        return $result;
    }

    /**
     * @return array<int, array{language: string, label: string, status: string}>
     */
    public function getCaptions(string $uid): array
    {
        $response = $this->apiRequest('get_captions', 'get', $this->videoEndpoint($uid).'/captions');
        $result = $response->json('result');

        if (! is_array($result)) {
            Log::warning('Cloudflare Stream returned an invalid caption list.');
            throw new CloudflareStreamException('Cloudflare Stream returned invalid caption metadata.');
        }

        return collect($result)
            ->filter(fn ($caption): bool => is_array($caption)
                && is_string($caption['language'] ?? null)
                && is_string($caption['label'] ?? null))
            ->map(fn (array $caption): array => [
                'language' => $caption['language'],
                'label' => $caption['label'],
                'status' => is_string($caption['status'] ?? null) ? $caption['status'] : 'unknown',
            ])
            ->values()
            ->all();
    }

    public function createSignedToken(string $uid): string
    {
        $response = $this->apiRequest(
            'create_signed_token',
            'post',
            $this->videoEndpoint($uid).'/token',
            ['exp' => now()->addHour()->timestamp],
        );
        $token = $response->json('result.token');

        if (! is_string($token) || $token === '') {
            Log::warning('Cloudflare Stream returned an invalid signed playback token.');
            throw new CloudflareStreamException('Cloudflare Stream could not create a playback session.');
        }

        return $token;
    }

    public function playerUrl(string $signedToken): string
    {
        $this->assertPlaybackConfigured();
        $subdomain = (string) config('services.cloudflare.stream.customer_subdomain');

        return 'https://'.$subdomain.'/'.rawurlencode($signedToken).'/iframe';
    }

    public function assertPlaybackConfigured(): void
    {
        $subdomain = (string) config('services.cloudflare.stream.customer_subdomain');
        if (! preg_match('/^customer-[a-z0-9-]+\.cloudflarestream\.com$/i', $subdomain)) {
            throw new CloudflareStreamException(
                'Cloudflare Stream playback is not configured.',
                503,
            );
        }
    }

    public function deleteVideo(string $uid): void
    {
        $response = $this->apiRequest('delete_video', 'delete', $this->videoEndpoint($uid), allowNotFound: true);

        if (! $response->successful() && $response->status() !== 404) {
            $this->logProviderFailure('delete_video', $response);
            throw new CloudflareStreamException('Cloudflare Stream could not delete the video.');
        }
    }

    private function apiRequest(
        string $operation,
        string $method,
        string $url,
        array $data = [],
        bool $allowNotFound = false,
    ): Response {
        $this->ensureApiConfigured();

        try {
            $response = $this->request()->{$method}($url, $data);
        } catch (ConnectionException $exception) {
            Log::warning('Cloudflare Stream connection failed.', ['operation' => $operation]);
            throw new CloudflareStreamException(
                'Cloudflare Stream is temporarily unavailable.',
                502,
                $exception,
            );
        }

        if (($allowNotFound && $response->status() === 404) || $response->successful()) {
            if ($method === 'delete' || $allowNotFound && $response->status() === 404) {
                return $response;
            }

            if ($response->json('success') === true && is_array($response->json('result'))) {
                return $response;
            }
        }

        $this->logProviderFailure($operation, $response);
        throw new CloudflareStreamException('Cloudflare Stream request failed.');
    }

    private function request()
    {
        return Http::withToken((string) config('services.cloudflare.stream.api_token'))
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(30);
    }

    private function streamEndpoint(): string
    {
        return 'https://api.cloudflare.com/client/v4/accounts/'
            .rawurlencode((string) config('services.cloudflare.stream.account_id'))
            .'/stream';
    }

    private function videoEndpoint(string $uid): string
    {
        if (! preg_match('/^[A-Za-z0-9_-]{8,128}$/', $uid)) {
            throw new CloudflareStreamException('The Cloudflare video identifier is invalid.', 422);
        }

        return $this->streamEndpoint().'/'.rawurlencode($uid);
    }

    private function ensureApiConfigured(): void
    {
        if (
            ! is_string(config('services.cloudflare.stream.account_id'))
            || config('services.cloudflare.stream.account_id') === ''
            || ! is_string(config('services.cloudflare.stream.api_token'))
            || config('services.cloudflare.stream.api_token') === ''
        ) {
            throw new CloudflareStreamException('Cloudflare Stream uploads are not configured.', 503);
        }
    }

    private function logProviderFailure(string $operation, Response $response): void
    {
        Log::warning('Cloudflare Stream API request failed.', [
            'operation' => $operation,
            'status' => $response->status(),
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Movie;
use App\Models\Role;
use App\Models\Season;
use App\Models\Series;
use App\Models\User;
use App\Models\VideoAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CloudflareStreamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.cloudflare.stream.account_id' => 'test-account',
            'services.cloudflare.stream.api_token' => 'test-api-token',
            'services.cloudflare.stream.customer_subdomain' => 'customer-test.cloudflarestream.com',
            'services.cloudflare.stream.webhook_secret' => 'test-webhook-secret',
            'services.cloudflare.stream.max_upload_bytes' => 1000000000,
            'services.cloudflare.stream.max_duration_seconds' => 21600,
            'services.video_stream.driver' => 'local',
            'services.video_stream.local_disk' => 'video-assets',
            'services.video_stream.local_max_upload_bytes' => 1000000000,
            'services.video_stream.local_allowed_mime_types' => ['video/mp4', 'video/webm'],
        ]);
    }

    public function test_content_manager_can_create_and_resume_a_direct_upload_session(): void
    {
        $admin = $this->userWithRole('content-manager');
        $movie = Movie::factory()->create();
        $uploadUrl = 'https://upload.videodelivery.net/resumable-upload-id';
        Http::fake([
            'api.cloudflare.com/client/v4/accounts/test-account/stream?direct_user=true' => Http::response('', 201, [
                'Location' => $uploadUrl,
                'stream-media-id' => str_repeat('a', 32),
            ]),
        ]);

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/video-assets/uploads', [
            'name' => 'Community short film',
            'assetable_type' => 'movie',
            'assetable_id' => $movie->id,
            'file_name' => 'community-short.mp4',
            'file_type' => 'video/mp4',
            'file_size' => 1024,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'uploading')
            ->assertJsonMissingPath('data.upload_url')
            ->assertJsonPath('upload_url', $uploadUrl);

        $assetId = $response->json('data.id');
        $asset = VideoAsset::query()->findOrFail($assetId);
        $this->assertSame($uploadUrl, $asset->upload_url);
        $this->assertFalse($asset->playback_ready);

        Http::assertSent(fn (ClientRequest $request): bool => $request->hasHeader('Tus-Resumable', '1.0.0')
            && $request->hasHeader('Upload-Length', '1024')
            && str_contains($request->header('Upload-Metadata')[0], 'requiresignedurls'));

        $this->actingAs($admin)
            ->getJson("/api/v1/admin/video-assets/{$assetId}/upload-session")
            ->assertOk()
            ->assertJsonPath('data.file_size', 1024)
            ->assertJsonPath('data.upload_url', $uploadUrl);
    }

    public function test_local_upload_playback_and_range_delivery_work_without_cloudflare(): void
    {
        Storage::fake('video-assets');
        $admin = $this->userWithRole('content-manager');
        $movie = Movie::factory()->create(['is_published' => true]);
        $file = UploadedFile::fake()->create('community.mp4', 1024, 'video/mp4');

        $response = $this->actingAs($admin)
            ->post('/api/v1/admin/video-assets/local-uploads', [
                'name' => 'Local community film',
                'assetable_type' => 'movie',
                'assetable_id' => $movie->id,
                'file' => $file,
            ])
            ->assertCreated();

        $asset = VideoAsset::query()->findOrFail($response->json('data.id'));
        $this->assertSame('local', $asset->provider);
        $this->assertTrue($asset->playback_ready);
        Storage::disk('video-assets')->assertExists($asset->local_path);

        $this->getJson("/api/v1/videos/{$asset->id}/playback")
            ->assertOk()
            ->assertJsonPath('data.player_type', 'html5')
            ->assertJsonPath('data.content.type', 'movie');

        $this->get("/api/v1/videos/{$asset->id}/stream")
            ->assertOk()
            ->assertHeader('Accept-Ranges', 'bytes');
        Http::assertNothingSent();

        $movie->update(['is_published' => false]);
        $this->get("/api/v1/videos/{$asset->id}/stream")->assertNotFound();
    }

    public function test_customers_cannot_create_upload_sessions_and_invalid_files_are_rejected(): void
    {
        $customer = User::factory()->create();
        $movie = Movie::factory()->create();

        $this->actingAs($customer)->postJson('/api/v1/admin/video-assets/uploads', [
            'name' => 'Unauthorized',
            'assetable_type' => 'movie',
            'assetable_id' => $movie->id,
            'file_name' => 'unauthorized.mp4',
            'file_type' => 'video/mp4',
            'file_size' => 1024,
        ])->assertForbidden();

        $this->actingAs($this->userWithRole('content-manager'))
            ->postJson('/api/v1/admin/video-assets/uploads', [
                'name' => 'Bad file',
                'assetable_type' => 'movie',
                'assetable_id' => $movie->id,
                'file_name' => 'payload.exe',
                'file_type' => 'application/octet-stream',
                'file_size' => 1024,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file_type');
    }

    public function test_webhook_signature_is_required_and_ready_requires_all_provider_flags(): void
    {
        $movie = Movie::factory()->create(['is_published' => true]);
        $asset = $movie->videoAssets()->create([
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => str_repeat('b', 32),
            'name' => 'Webhook test',
            'status' => 'uploading',
            'upload_url' => 'https://upload.videodelivery.net/private',
            'metadata' => [],
        ]);

        $payload = [
            'uid' => $asset->provider_asset_id,
            'status' => ['state' => 'ready', 'pctComplete' => '99.9'],
            'readyToStream' => true,
            'duration' => 145.4,
            'modified' => '2026-12-22T10:00:00Z',
        ];
        $this->sendWebhook($payload, 'invalid')
            ->assertUnauthorized();

        $this->sendWebhook($payload)
            ->assertOk();

        $asset->refresh();
        $this->assertSame('processing', $asset->status);
        $this->assertFalse($asset->playback_ready);
        $this->assertSame(99, $asset->processing_percentage);

        $payload['status']['pctComplete'] = '100.000000';
        $this->sendWebhook($payload)->assertOk();
        $asset->refresh();
        $this->assertSame('ready', $asset->status);
        $this->assertTrue($asset->playback_ready);
        $this->assertSame(146, $asset->duration_seconds);
        $this->assertNotNull($asset->processing_completed_at);
        $this->assertNull($asset->upload_url);
    }

    public function test_out_of_order_webhook_does_not_regress_ready_status(): void
    {
        $asset = VideoAsset::factory()->create([
            'status' => 'ready',
            'playback_ready' => true,
            'metadata' => ['cloudflare' => ['modified' => '2026-12-22T12:00:00Z']],
        ]);
        $payload = [
            'uid' => $asset->provider_asset_id,
            'status' => ['state' => 'inprogress', 'pctComplete' => 50],
            'readyToStream' => false,
            'modified' => '2026-12-22T11:00:00Z',
        ];

        $this->sendWebhook($payload)->assertOk();
        $this->assertSame('ready', $asset->refresh()->status);
        $this->assertTrue($asset->playback_ready);
    }

    public function test_playback_returns_short_lived_signed_player_url_only_for_published_ready_content(): void
    {
        $movie = Movie::factory()->create(['is_published' => true]);
        $asset = $movie->videoAssets()->create([
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => str_repeat('c', 32),
            'name' => 'Published community film',
            'status' => 'ready',
            'playback_ready' => true,
            'duration_seconds' => 90,
        ]);
        Http::fake([
            'api.cloudflare.com/client/v4/accounts/test-account/stream/*/token' => Http::response([
                'success' => true,
                'result' => ['token' => 'short-lived-test-token'],
            ]),
        ]);

        $this->getJson("/api/v1/videos/{$asset->id}/playback")
            ->assertOk()
            ->assertJsonPath('data.player_url', 'https://customer-test.cloudflarestream.com/short-lived-test-token/iframe')
            ->assertJsonPath('data.duration_seconds', 90)
            ->assertJsonPath('data.content.type', 'movie')
            ->assertJsonMissingPath('data.content.provider_asset_id');
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST'
            && str_ends_with($request->url(), '/token')
            && $request->data()['exp'] > now()->timestamp);

        $hiddenMovie = Movie::factory()->create(['is_published' => false]);
        $hiddenAsset = $hiddenMovie->videoAssets()->create([
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => str_repeat('d', 32),
            'status' => 'ready',
            'playback_ready' => true,
        ]);
        $this->getJson("/api/v1/videos/{$hiddenAsset->id}/playback")->assertNotFound();
    }

    public function test_unpublished_series_or_episode_never_receives_a_playback_token(): void
    {
        $series = Series::factory()->create(['is_published' => false]);
        $season = Season::factory()->create(['series_id' => $series->id]);
        $episode = Episode::factory()->create(['season_id' => $season->id, 'is_published' => true]);
        $asset = $episode->videoAssets()->create([
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => str_repeat('e', 32),
            'status' => 'ready',
            'playback_ready' => true,
        ]);

        Http::fake();
        $this->getJson("/api/v1/videos/{$asset->id}/playback")->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_public_catalog_exposes_only_ready_asset_ids_without_provider_identifiers(): void
    {
        $movie = Movie::factory()->create(['is_published' => true]);
        $movie->videoAssets()->create([
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => str_repeat('f', 32),
            'status' => 'processing',
            'playback_ready' => false,
        ]);
        $readyMovieAsset = $movie->videoAssets()->create([
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => str_repeat('1', 32),
            'status' => 'ready',
            'playback_ready' => true,
        ]);

        $this->getJson("/api/v1/movies/{$movie->id}")
            ->assertOk()
            ->assertJsonPath('data.playback_video_id', $readyMovieAsset->id)
            ->assertJsonMissingPath('data.provider_asset_id');

        $series = Series::factory()->create(['is_published' => true]);
        $season = Season::factory()->create(['series_id' => $series->id]);
        $episode = Episode::factory()->create(['season_id' => $season->id, 'is_published' => true]);
        $readyEpisodeAsset = $episode->videoAssets()->create([
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => str_repeat('2', 32),
            'status' => 'ready',
            'playback_ready' => true,
        ]);

        $this->getJson("/api/v1/series/{$series->id}/seasons/{$season->id}/episodes")
            ->assertOk()
            ->assertJsonPath('data.0.playback_video_id', $readyEpisodeAsset->id)
            ->assertJsonMissingPath('data.0.provider_asset_id');
    }

    public function test_video_asset_deletion_requires_super_admin_and_unpublished_content(): void
    {
        $admin = $this->userWithRole('admin');
        $superAdmin = $this->userWithRole('super-admin');
        $movie = Movie::factory()->create(['is_published' => true]);
        $asset = $movie->videoAssets()->create([
            'provider' => 'cloudflare_stream',
            'provider_asset_id' => str_repeat('3', 32),
            'status' => 'error',
        ]);
        Http::fake([
            'api.cloudflare.com/client/v4/accounts/test-account/stream/*' => Http::response('', 204),
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/v1/admin/video-assets/{$asset->id}")
            ->assertForbidden();
        $this->actingAs($superAdmin)
            ->deleteJson("/api/v1/admin/video-assets/{$asset->id}")
            ->assertConflict();
        Http::assertNothingSent();

        $movie->update(['is_published' => false]);
        $this->actingAs($superAdmin)
            ->deleteJson("/api/v1/admin/video-assets/{$asset->id}")
            ->assertOk();
        $this->assertSoftDeleted('video_assets', ['id' => $asset->id]);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'DELETE');
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);
        $user->roles()->attach($role);

        return $user;
    }

    private function sendWebhook(array $payload, ?string $signatureOverride = null)
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'test-webhook-secret');
        $header = $signatureOverride ?? "time={$timestamp},sig1={$signature}";

        return $this->call(
            'POST',
            '/api/v1/webhooks/cloudflare/stream',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_WEBHOOK_SIGNATURE' => $header,
            ],
            $body,
        );
    }
}

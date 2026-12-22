<?php

namespace Tests\Integration;

use App\Models\AdPlacement;
use App\Models\Advertisement;
use App\Models\Movie;
use App\Models\Role;
use App\Models\User;
use App\Models\VideoAsset;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class LiveMySqlStreamingTest extends TestCase
{
    use DatabaseTransactions;

    private array $storedPaths = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'mysql') {
            $this->markTestSkipped('Run this explicit integration test against the configured MySQL development database.');
        }

        config([
            'services.video_stream.driver' => 'local',
            'services.video_stream.local_disk' => 'video-assets',
            'services.video_stream.local_max_upload_bytes' => 1048576,
            'services.video_stream.local_allowed_mime_types' => ['video/mp4'],
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->storedPaths as $path) {
            Storage::disk('video-assets')->deleteDirectory(dirname($path));
        }

        parent::tearDown();
    }

    public function test_local_movie_upload_playback_progress_watchlist_reviews_ads_and_authorization(): void
    {
        $contentManagerRole = Role::query()->firstOrCreate(
            ['slug' => 'content-manager'],
            ['name' => 'Content Manager'],
        );
        $admin = User::factory()->create();
        $admin->roles()->attach($contentManagerRole);
        $customer = User::factory()->create();
        $movie = Movie::factory()->create(['is_published' => true]);
        $videoContents = pack('N', 24).'ftypisom'.pack('N', 0).'isomiso2'.str_repeat("\0", 65536);

        $upload = $this->actingAs($admin)->post('/api/v1/admin/video-assets/local-uploads', [
            'name' => 'Temporary MySQL integration video',
            'assetable_type' => 'movie',
            'assetable_id' => $movie->id,
            'file' => UploadedFile::fake()->createWithContent('integration.mp4', $videoContents)->mimeType('video/mp4'),
        ])->assertCreated();

        $asset = VideoAsset::query()->findOrFail($upload->json('data.id'));
        $this->storedPaths[] = $asset->local_path;
        $this->assertSame('local', $asset->provider);
        $this->assertTrue($asset->playback_ready);
        $this->assertSame(strlen($videoContents), filesize(Storage::disk('video-assets')->path($asset->local_path)));

        $this->actingAs($customer)
            ->post('/api/v1/admin/video-assets/local-uploads', [
                'name' => 'Unauthorized upload',
                'assetable_type' => 'movie',
                'assetable_id' => $movie->id,
                'file' => UploadedFile::fake()->create('unauthorized.mp4', 8, 'video/mp4'),
            ])
            ->assertForbidden();

        $this->getJson("/api/v1/videos/{$asset->id}/playback")
            ->assertOk()
            ->assertJsonPath('data.player_type', 'html5');

        $rangeResponse = $this->get("/api/v1/videos/{$asset->id}/stream", ['Range' => 'bytes=0-9']);
        $this->assertSame(206, $rangeResponse->baseResponse->getStatusCode());
        $rangeResponse->assertHeader('Accept-Ranges', 'bytes')
            ->assertHeader('Content-Range', 'bytes 0-9/'.strlen($videoContents));

        $this->actingAs($customer)
            ->postJson('/api/v1/user/history', [
                'movie_id' => $movie->id,
                'position_seconds' => 15,
                'duration_seconds' => 60,
                'completed' => false,
            ])
            ->assertCreated();
        $this->actingAs($customer)
            ->getJson('/api/v1/user/history?per_page=50')
            ->assertOk()
            ->assertJsonPath('data.0.movie.playback_video_id', $asset->id)
            ->assertJsonPath('data.0.position_seconds', 15);

        $watchlist = $this->actingAs($customer)
            ->postJson('/api/v1/user/watchlist', ['movie_id' => $movie->id])
            ->assertCreated();
        $this->actingAs($customer)
            ->postJson('/api/v1/user/watchlist', ['movie_id' => $movie->id])
            ->assertOk();
        $this->actingAs($customer)
            ->deleteJson('/api/v1/user/watchlist/'.$watchlist->json('data.id'))
            ->assertOk();

        $review = $this->actingAs($customer)
            ->postJson('/api/v1/reviews', [
                'movie_id' => $movie->id,
                'rating' => 8,
                'body' => 'Temporary integration review',
            ])
            ->assertCreated();
        $this->actingAs($customer)
            ->patchJson('/api/v1/reviews/'.$review->json('data.id'), [
                'rating' => 9,
                'body' => 'Updated integration review',
            ])
            ->assertOk();

        $placement = AdPlacement::query()->create([
            'name' => 'Temporary integration placement',
            'slug' => 'integration-'.Str::lower(Str::random(8)),
            'provider' => 'direct',
            'is_active' => true,
        ]);
        $advertisement = Advertisement::query()->create([
            'ad_placement_id' => $placement->id,
            'title' => 'Temporary integration campaign',
            'destination_url' => 'https://advertiser.example.com/',
            'priority' => 1,
            'is_active' => true,
        ]);
        $this->getJson('/api/v1/advertisements/placement/'.$placement->slug.'?locale=en')
            ->assertOk()
            ->assertJsonPath('data.0.id', $advertisement->id);
        $eventId = (string) Str::uuid();
        $this->postJson("/api/v1/advertisements/{$advertisement->id}/impression", [
            'event_id' => $eventId,
            'consent' => 'all',
        ])->assertOk();
        $this->get("/api/v1/advertisements/{$advertisement->id}/click?consent=all&event_id=".Str::uuid())
            ->assertRedirect('https://advertiser.example.com/');

        $draft = Movie::factory()->create(['is_published' => false]);
        $draftAsset = $draft->videoAssets()->create([
            'provider' => 'local',
            'provider_asset_id' => (string) Str::uuid(),
            'status' => 'ready',
            'playback_ready' => true,
            'local_path' => 'missing/draft.mp4',
            'mime_type' => 'video/mp4',
        ]);
        $this->get("/api/v1/videos/{$draftAsset->id}/stream")->assertNotFound();
    }
}

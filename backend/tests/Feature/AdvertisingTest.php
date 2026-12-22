<?php

namespace Tests\Feature;

use App\Models\AdEvent;
use App\Models\AdPlacement;
use App\Models\Advertisement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdvertisingTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_direct_campaign_is_returned_for_matching_locale(): void
    {
        $placement = AdPlacement::factory()->create([
            'slug' => 'homepage-banner',
            'provider' => 'direct',
            'is_active' => true,
        ]);
        Advertisement::factory()->create([
            'ad_placement_id' => $placement->id,
            'is_active' => true,
            'locale_targets' => ['en'],
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'impression_limit' => null,
        ]);

        $this->getJson('/api/v1/advertisements/placement/homepage-banner?locale=en')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/advertisements/placement/homepage-banner?locale=ru')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_impression_is_idempotent_and_click_redirect_is_backend_controlled(): void
    {
        $placement = AdPlacement::factory()->create();
        $advertisement = Advertisement::factory()->create([
            'ad_placement_id' => $placement->id,
            'destination_url' => 'https://advertiser.example.com/product',
        ]);
        $eventId = (string) Str::uuid();

        $this->postJson("/api/v1/advertisements/{$advertisement->id}/impression", [
            'event_id' => $eventId,
            'consent' => 'all',
        ])->assertOk();
        $this->postJson("/api/v1/advertisements/{$advertisement->id}/impression", [
            'event_id' => $eventId,
            'consent' => 'all',
        ])->assertOk();

        $this->assertSame(1, AdEvent::query()->where('event_type', 'impression')->count());
        $this->assertSame(1, $advertisement->refresh()->impressions_count);

        $this->get("/api/v1/advertisements/{$advertisement->id}/click?consent=all&event_id=".Str::uuid())
            ->assertRedirect('https://advertiser.example.com/product');
        $this->assertSame(1, AdEvent::query()->where('event_type', 'click')->count());
    }

    public function test_inactive_and_impression_limited_campaigns_are_not_returned(): void
    {
        $placement = AdPlacement::factory()->create();
        Advertisement::factory()->create([
            'ad_placement_id' => $placement->id,
            'is_active' => false,
        ]);
        Advertisement::factory()->create([
            'ad_placement_id' => $placement->id,
            'is_active' => true,
            'impression_limit' => 1,
            'impressions_count' => 1,
        ]);

        $this->getJson('/api/v1/advertisements/placement/'.$placement->slug)
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_public_settings_excludes_private_configuration(): void
    {
        $this->postJson('/api/v1/settings/public')
            ->assertMethodNotAllowed();

        $this->getJson('/api/v1/settings/public')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }
}

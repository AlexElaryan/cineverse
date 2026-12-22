<?php

namespace Tests\Feature;

use App\Models\AdPlacement;
use App\Models\Advertisement;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Season;
use App\Models\Series;
use App\Models\User;
use App\Models\WatchHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_movie_has_genres_and_watch_history_relationships(): void
    {
        $movie = Movie::factory()->create();
        $genre = Genre::factory()->create();
        $movie->genres()->attach($genre);

        $this->assertTrue($movie->genres()->whereKey($genre->id)->exists());
        $this->assertInstanceOf(Movie::class, $genre->movies()->first());
    }

    public function test_series_seasons_and_episodes_relationships(): void
    {
        $series = Series::factory()->create();
        $season = Season::factory()->create([
            'series_id' => $series->id,
            'season_number' => 1,
        ]);
        $episode = Episode::factory()->create([
            'season_id' => $season->id,
            'episode_number' => 1,
        ]);

        $this->assertTrue($series->seasons()->whereKey($season->id)->exists());
        $this->assertTrue($season->episodes()->whereKey($episode->id)->exists());
        $this->assertTrue($episode->season->is($season));
    }

    public function test_advertisement_belongs_to_placement(): void
    {
        $placement = AdPlacement::factory()->create();
        $advertisement = Advertisement::factory()->create([
            'ad_placement_id' => $placement->id,
        ]);

        $this->assertTrue($advertisement->placement->is($placement));
        $this->assertTrue($placement->advertisements()->whereKey($advertisement->id)->exists());
    }

    public function test_watch_history_factory_persists_progress(): void
    {
        $movie = Movie::factory()->create();
        $history = WatchHistory::factory()->create([
            'user_id' => User::factory()->create()->id,
            'movie_id' => $movie->id,
        ]);

        $this->assertGreaterThanOrEqual(0, $history->position_seconds);
        $this->assertNotNull($history->last_watched_at);
        $this->assertTrue($history->movie->is($movie));
    }
}

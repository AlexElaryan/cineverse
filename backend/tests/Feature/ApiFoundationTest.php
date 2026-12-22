<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Review;
use App\Models\Season;
use App\Models\Series;
use App\Models\User;
use App\Models\WatchHistory;
use App\Models\Watchlist;
use App\Support\PublicMediaUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_login_me_profile_and_logout(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'API User',
            'email' => 'api@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'super-admin',
        ])->assertCreated()
            ->assertJsonPath('data.email', 'api@example.com')
            ->assertJsonMissing(['role' => 'super-admin']);

        $this->postJson('/api/v1/auth/logout')->assertOk();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'api@example.com',
            'password' => 'password123',
        ])->assertOk();

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'api@example.com');

        $this->patchJson('/api/v1/auth/profile', [
            'name' => 'Updated User',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated User');
    }

    public function test_registration_rejects_duplicate_email_and_invalid_data(): void
    {
        User::factory()->create(['email' => 'duplicate@example.com']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'User',
            'email' => 'duplicate@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(422)->assertJsonValidationErrors('email');

        $this->postJson('/api/v1/auth/register', [
            'name' => '',
            'email' => 'invalid',
            'password' => 'short',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_login_rejects_incorrect_password(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'incorrect',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_private_auth_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->patchJson('/api/v1/auth/profile', ['name' => 'Guest'])->assertUnauthorized();
        $this->getJson('/api/v1/user/watchlist')->assertUnauthorized();
    }

    public function test_public_movie_listing_filtering_and_published_protection(): void
    {
        $drama = Genre::factory()->create(['name' => 'Drama', 'slug' => 'drama']);
        $published = Movie::factory()->create([
            'title' => 'Public Amber Story',
            'is_published' => true,
            'rating' => 8.4,
        ]);
        $published->genres()->attach($drama);

        Movie::factory()->create([
            'title' => 'Hidden Story',
            'is_published' => false,
        ]);

        $this->getJson('/api/v1/movies?q=Amber')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Public Amber Story');

        $this->getJson('/api/v1/movies?genre_slug=drama&sort=rating')->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/movies/'.$published->id)->assertOk();
        $hidden = Movie::factory()->create(['is_published' => false]);
        $this->getJson('/api/v1/movies/'.$hidden->id)->assertNotFound();
    }

    public function test_movie_search_pagination_and_sorting(): void
    {
        Movie::factory()->count(18)->create(['is_published' => true]);

        $this->getJson('/api/v1/movies?per_page=5&page=2&sort=release_date')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5);
    }

    public function test_catalog_media_paths_are_returned_as_public_urls(): void
    {
        Storage::fake('public');
        $path = 'movies/posters/amber-lighthouse.jpg';
        Movie::factory()->create([
            'is_published' => true,
            'poster_url' => $path,
        ]);

        $this->getJson('/api/v1/movies')
            ->assertOk()
            ->assertJsonPath('data.0.poster_url', Storage::disk('public')->url($path));

        $this->assertSame(
            'https://cdn.example.test/poster.jpg',
            PublicMediaUrl::resolve('https://cdn.example.test/poster.jpg'),
        );
    }

    public function test_series_listing_details_seasons_and_episode_publishing(): void
    {
        $series = Series::factory()->create(['is_published' => true]);
        $season = Season::factory()->create([
            'series_id' => $series->id,
            'season_number' => 1,
        ]);
        Episode::factory()->create([
            'season_id' => $season->id,
            'episode_number' => 1,
            'is_published' => true,
        ]);
        Episode::factory()->create([
            'season_id' => $season->id,
            'episode_number' => 2,
            'is_published' => false,
        ]);

        $this->getJson('/api/v1/series')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/series/'.$series->id)->assertOk();
        $this->getJson('/api/v1/series/'.$series->id.'/seasons')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/series/'.$series->id.'/seasons/'.$season->id.'/episodes')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $hidden = Series::factory()->create(['is_published' => false]);
        $this->getJson('/api/v1/series/'.$hidden->id)->assertNotFound();
    }

    public function test_genre_listing_details_and_search(): void
    {
        $genre = Genre::factory()->create(['name' => 'Mystery', 'slug' => 'mystery', 'is_active' => true]);
        $movie = Movie::factory()->create(['is_published' => true]);
        $movie->genres()->attach($genre);

        $this->getJson('/api/v1/genres')->assertOk()->assertJsonFragment(['slug' => 'mystery']);
        $this->getJson('/api/v1/genres/mystery')
            ->assertOk()
            ->assertJsonPath('data.movie_count', 1);

        $this->getJson('/api/v1/search?q= '.trim($movie->title))
            ->assertOk()
            ->assertJsonStructure(['data' => ['movies', 'series'], 'meta']);
    }

    public function test_global_search_rejects_empty_input_and_returns_grouped_results(): void
    {
        $this->getJson('/api/v1/search')->assertStatus(422);

        Movie::factory()->create(['title' => 'Findable Movie', 'is_published' => true]);
        Series::factory()->create(['title' => 'Findable Series', 'is_published' => true]);

        $this->getJson('/api/v1/search?q=Findable')->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'movies',
                    'series',
                ],
            ]);
    }

    public function test_watchlist_creation_listing_and_ownership_delete(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $movie = Movie::factory()->create(['is_published' => true]);

        $this->actingAs($user)
            ->postJson('/api/v1/user/watchlist', ['movie_id' => $movie->id])
            ->assertCreated();

        $watchlist = Watchlist::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->getJson('/api/v1/user/watchlist')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($other)
            ->deleteJson('/api/v1/user/watchlist/'.$watchlist->id)
            ->assertForbidden();

        $this->actingAs($user)
            ->deleteJson('/api/v1/user/watchlist/'.$watchlist->id)
            ->assertOk();

        $draft = Movie::factory()->create(['is_published' => false]);
        $this->actingAs($user)
            ->postJson('/api/v1/user/watchlist', ['movie_id' => $draft->id])
            ->assertNotFound();
    }

    public function test_watch_history_tracking_update_and_ownership(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $movie = Movie::factory()->create(['is_published' => true]);

        $this->actingAs($user)
            ->postJson('/api/v1/user/history', [
                'movie_id' => $movie->id,
                'position_seconds' => 125,
                'duration_seconds' => 600,
                'completed' => false,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.position_seconds', 125);

        $history = WatchHistory::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($other)
            ->patchJson('/api/v1/user/history/'.$history->id, [
                'position_seconds' => 500,
                'completed' => true,
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->patchJson('/api/v1/user/history/'.$history->id, [
                'position_seconds' => 500,
                'completed' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.position_seconds', 500)
            ->assertJsonPath('data.completed', true);
    }

    public function test_review_validation_duplicate_and_public_approved_reviews(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['is_published' => true]);

        $this->actingAs($user)
            ->postJson('/api/v1/reviews', [
                'movie_id' => $movie->id,
                'rating' => 11,
            ])
            ->assertStatus(422);

        $this->actingAs($user)
            ->postJson('/api/v1/reviews', [
                'movie_id' => $movie->id,
                'rating' => 8.5,
                'body' => 'A solid fictional title.',
            ])
            ->assertCreated();

        $this->actingAs($user)
            ->postJson('/api/v1/reviews', [
                'movie_id' => $movie->id,
                'rating' => 9,
            ])
            ->assertStatus(422);

        $review = Review::query()->firstOrFail();
        $review->update(['status' => 'approved']);

        $this->getJson('/api/v1/movies/'.$movie->id.'/reviews')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($user)
            ->patchJson('/api/v1/reviews/'.$review->id, [
                'rating' => 9,
                'body' => 'Updated review.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');
        $this->actingAs(User::factory()->create())
            ->deleteJson('/api/v1/reviews/'.$review->id)
            ->assertForbidden();
        $this->actingAs($user)
            ->deleteJson('/api/v1/reviews/'.$review->id)
            ->assertOk();

        $draft = Movie::factory()->create(['is_published' => false]);
        $this->actingAs($user)
            ->postJson('/api/v1/reviews', ['movie_id' => $draft->id, 'rating' => 8])
            ->assertNotFound();
    }

    public function test_reviews_require_authentication(): void
    {
        $movie = Movie::factory()->create(['is_published' => true]);

        $this->postJson('/api/v1/reviews', [
            'movie_id' => $movie->id,
            'rating' => 8,
        ])->assertUnauthorized();
    }
}

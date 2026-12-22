<?php

namespace Database\Seeders;

use App\Models\AdPlacement;
use App\Models\Advertisement;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Role;
use App\Models\Season;
use App\Models\Series;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach ([['Super Admin', 'super-admin'], ['Admin', 'admin'], ['Content Manager', 'content-manager'], ['Customer', 'customer']] as [$name, $slug]) {
                Role::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
            }

            $genreNames = [
                'Action', 'Adventure', 'Animation', 'Comedy', 'Crime', 'Documentary',
                'Drama', 'Fantasy', 'Horror', 'Mystery', 'Romance', 'Sci-Fi', 'Thriller',
            ];
            $genres = collect($genreNames)->mapWithKeys(function (string $name): array {
                $slug = str($name)->lower()->replace(' ', '-')->replace('Sci-Fi', 'sci-fi')->value();
                $genre = Genre::query()->firstOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'is_active' => true],
                );

                return [$name => $genre];
            });

            $movies = [
                [
                    'title' => 'The Amber Lighthouse',
                    'slug' => 'the-amber-lighthouse',
                    'description' => 'An original fictional drama about a remote lighthouse keeper and an approaching storm.',
                    'release_date' => '2025-04-18',
                    'runtime_minutes' => 112,
                    'country' => 'Iceland',
                    'language' => 'English',
                    'director' => 'Development Sample',
                    'rating' => 8.2,
                ],
                [
                    'title' => 'Beyond the Quiet Hills',
                    'slug' => 'beyond-the-quiet-hills',
                    'description' => 'A fictional mystery about a cartographer tracing an abandoned mountain route.',
                    'release_date' => '2024-09-06',
                    'runtime_minutes' => 98,
                    'country' => 'Canada',
                    'language' => 'English',
                    'director' => 'Development Sample',
                    'rating' => 7.8,
                ],
                [
                    'title' => 'Aster and the Paper Stars',
                    'slug' => 'aster-and-the-paper-stars',
                    'description' => 'A family adventure created for Cineverse development and demonstration.',
                    'release_date' => '2026-02-20',
                    'runtime_minutes' => 86,
                    'country' => 'Japan',
                    'language' => 'Japanese',
                    'director' => 'Development Sample',
                    'rating' => 8.6,
                ],
            ];

            foreach ($movies as $data) {
                Movie::query()->updateOrCreate(
                    ['slug' => $data['slug']],
                    $data + [
                        'is_published' => true,
                        'published_at' => now(),
                        'cast' => ['Fictional Ensemble Cast'],
                    ],
                );
            }

            $firstMovie = Movie::query()->where('slug', 'the-amber-lighthouse')->firstOrFail();
            $firstMovie->genres()->sync([
                $genres['Drama']->id,
                $genres['Mystery']->id,
            ]);
            Movie::query()->where('slug', 'beyond-the-quiet-hills')->firstOrFail()
                ->genres()->sync([$genres['Mystery']->id, $genres['Adventure']->id]);
            Movie::query()->where('slug', 'aster-and-the-paper-stars')->firstOrFail()
                ->genres()->sync([$genres['Animation']->id, $genres['Adventure']->id]);

            $series = Series::query()->updateOrCreate(
                ['slug' => 'the-northern-exchange'],
                [
                    'title' => 'The Northern Exchange',
                    'description' => 'An original fictional series about a community radio station in a remote northern town.',
                    'release_date' => '2025-11-01',
                    'country' => 'Norway',
                    'language' => 'English',
                    'cast' => ['Fictional Ensemble Cast'],
                    'rating' => 8.4,
                    'is_published' => true,
                    'published_at' => now(),
                ],
            );
            $series->genres()->sync([$genres['Drama']->id, $genres['Mystery']->id]);

            foreach ([
                ['number' => 1, 'title' => 'Winter Frequency'],
                ['number' => 2, 'title' => 'Signals in the Snow'],
            ] as $seasonData) {
                $season = Season::query()->updateOrCreate(
                    ['series_id' => $series->id, 'season_number' => $seasonData['number']],
                    [
                        'title' => $seasonData['title'],
                        'description' => 'Fictional development season.',
                        'release_date' => $seasonData['number'] === 1 ? '2025-11-01' : '2026-02-01',
                    ],
                );

                foreach (range(1, 2) as $episodeNumber) {
                    Episode::query()->updateOrCreate(
                        ['season_id' => $season->id, 'episode_number' => $episodeNumber],
                        [
                            'title' => 'Episode '.$episodeNumber,
                            'description' => 'Fictional episode description for Cineverse development.',
                            'runtime_minutes' => 42,
                            'is_published' => true,
                            'published_at' => now(),
                        ],
                    );
                }
            }

            $homepagePlacement = AdPlacement::query()->updateOrCreate(
                ['slug' => 'homepage-promo'],
                [
                    'name' => 'Homepage promotional banner',
                    'provider' => 'direct',
                    'configuration' => ['format' => 'banner'],
                    'is_active' => true,
                ],
            );

            foreach ([
                'movie-catalog' => 'Movie catalog',
                'series-catalog' => 'Series catalog',
                'movie-detail' => 'Movie details',
                'series-detail' => 'Series details',
            ] as $slug => $name) {
                AdPlacement::query()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'provider' => 'direct',
                        'configuration' => ['format' => 'banner'],
                        'is_active' => true,
                    ],
                );
            }

            Advertisement::query()->updateOrCreate(
                ['title' => 'Cineverse Development Campaign'],
                [
                    'ad_placement_id' => $homepagePlacement->id,
                    'image_url' => null,
                    'destination_url' => null,
                    'vast_url' => null,
                    'priority' => 0,
                    'is_active' => false,
                ],
            );

            WebsiteSetting::query()->updateOrCreate(['key' => 'advertising_consent_required'], [
                'value' => 'true',
                'type' => 'boolean',
            ]);
            WebsiteSetting::query()->updateOrCreate(['key' => 'site_name'], [
                'value' => 'Cineverse',
                'type' => 'string',
            ]);

            $testUser = User::query()->firstOrCreate(
                ['email' => 'test@example.com'],
                ['name' => 'Test User', 'password' => bcrypt('password')],
            );
            $testUser->roles()->syncWithoutDetaching(
                Role::query()->whereIn('slug', ['admin', 'content-manager'])->pluck('id'),
            );

            User::factory(5)->create();
        });
    }
}

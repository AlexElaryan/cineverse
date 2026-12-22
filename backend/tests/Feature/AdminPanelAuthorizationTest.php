<?php

namespace Tests\Feature;

use App\Filament\Resources\Movies\MovieResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\WebsiteSettings\WebsiteSettingResource;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Role;
use App\Models\Season;
use App\Models\Series;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrative_roles_can_enter_the_panel(): void
    {
        $customer = $this->userWithRole('customer');
        $contentManager = $this->userWithRole('content-manager');

        $this->actingAs($customer)->get('/admin')->assertForbidden();

        $this->actingAs($contentManager)->get('/admin')->assertOk();
        $this->assertFalse(UserResource::canViewAny());
        $this->assertFalse(WebsiteSettingResource::canViewAny());
    }

    public function test_admin_dashboard_and_catalog_forms_render(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->get('/admin/movies/create')->assertOk();
        $this->get('/admin/series/create')->assertOk();
        $this->get('/admin/episodes/create')->assertOk();
        $this->get('/admin/seasons/create')->assertOk();
        $this->assertTrue(MovieResource::canViewAny());
        $this->assertTrue(UserResource::canViewAny());
        $this->assertFalse(WebsiteSettingResource::canViewAny());
    }

    public function test_catalog_detail_pages_render_their_relation_managers(): void
    {
        $this->actingAs($this->userWithRole('admin'));

        $movie = Movie::factory()->create();
        $series = Series::factory()->create();
        $season = Season::factory()->create(['series_id' => $series->id]);
        $episode = Episode::factory()->create(['season_id' => $season->id]);
        $genre = Genre::factory()->create();
        $movie->genres()->attach($genre);
        $series->genres()->attach($genre);

        $this->get("/admin/movies/{$movie->id}")->assertOk();
        $this->get("/admin/series/{$series->id}")->assertOk();
        $this->get("/admin/seasons/{$season->id}")->assertOk();
        $this->get("/admin/episodes/{$episode->id}")->assertOk();
        $this->get("/admin/genres/{$genre->id}")->assertOk();
    }

    public function test_authorized_admin_resource_indexes_render(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin);
        foreach ([
            '/admin/genres',
            '/admin/users',
            '/admin/video-assets',
            '/admin/advertisements',
            '/admin/ad-placements',
            '/admin/ad-events',
            '/admin/reviews',
        ] as $path) {
            $this->get($path)->assertOk();
        }

        $superAdmin = $this->userWithRole('super-admin');
        WebsiteSetting::query()->create([
            'key' => 'site_name',
            'value' => 'Cineverse',
            'type' => 'string',
        ]);

        $this->actingAs($superAdmin)
            ->get('/admin/website-settings')
            ->assertOk();

        $this->assertTrue(WebsiteSettingResource::canViewAny());
    }

    public function test_last_super_admin_cannot_be_deleted_or_demoted(): void
    {
        $superAdmin = $this->userWithRole('super-admin');
        $policy = new UserPolicy;

        $this->assertFalse($policy->delete($superAdmin, $superAdmin));
        $this->assertFalse($policy->update($superAdmin, $superAdmin));

        $anotherSuperAdmin = $this->userWithRole('super-admin');
        $this->assertTrue($policy->delete($superAdmin, $anotherSuperAdmin));
    }

    public function test_super_admin_bootstrap_is_confirmation_gated_and_uses_existing_users(): void
    {
        $user = User::factory()->create();

        $this->artisan('cineverse:grant-super-admin', ['email' => $user->email])
            ->expectsConfirmation("Grant the Super Admin role to {$user->email}?", 'yes')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->roles()->where('slug', 'super-admin')->exists());
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $role = Role::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => str($slug)->replace('-', ' ')->title()],
        );
        $user->roles()->attach($role);

        return $user;
    }
}

# Cineverse administration

The Filament administration panel is served by Laravel at `/admin`. It uses the
existing Laravel session guard; panel access is checked against the user's role
records, not a client-side flag.

## Access and roles

| Role | Access |
| --- | --- |
| Super Admin | Full panel access, including settings and privileged user management |
| Admin | Catalog, advertising, moderation, and user management |
| Content Manager | Movies, series, seasons, episodes, genres, and video metadata |
| Customer | No panel access |

Public registration continues to assign the default customer role. Admin users
can assign only customer and content-manager roles; Super Admin is not assignable
through the user form. Users cannot edit their own role through the panel.
Administrative role changes are kept out of public API routes.

To bootstrap Super Admin access, first create an account through the existing
registration flow, then run the following command on a trusted server shell and
confirm the prompt:

```sh
cd backend
php artisan cineverse:grant-super-admin admin@example.com
```

This command only operates on an existing, non-deleted user and is not exposed
over HTTP. The development seeder creates `test@example.com` with password
`password` and grants it Admin/Content Manager access; those sample credentials
must not be used in production.

## Managed data

- **Catalog:** movies, series, seasons, episodes, genres, artwork, publication
  state, and relationships. Seasons have no independent publication column in
  the existing schema; episode visibility is controlled by each episode's
  publication state and its series.
- **Media:** provider metadata and Cloudflare Stream IDs only. Large video
  files and Cloudflare credentials are not stored in the database or exposed
  by the panel.
- **Users:** profile details, role assignments within the acting admin's
  permitted role set, and soft-delete/restore account status. Passwords and
  authentication tokens are never displayed.
- **Advertising:** campaigns, placements, priorities, dates, activation, and
  recorded impression/click events. The dashboard reports database event counts;
  no revenue is inferred.
- **Moderation and settings:** review status moderation, plus generic key/value
  website settings stored in the existing settings table.

With `VIDEO_STREAM_DRIVER=local`, Video Assets uploads are private multipart
uploads stored in Laravel storage and become immediately ready for published
content. Cloudflare TUS uploads remain available with
`VIDEO_STREAM_DRIVER=cloudflare`. Direct-ad campaigns can include locale
targets and optional impression limits; AdSense and IMA configurations remain
inactive unless external credentials or valid VAST sources are explicitly set.

Movie, series, season, and episode image uploads use Laravel's `public` storage
disk. For local development, create the public storage symlink once:

```sh
cd backend
php artisan storage:link
```

Uploaded file paths are converted to public URLs in the existing API resources.
External URLs already stored in the database remain unchanged.

The dashboard's saved playback-position aggregate is labeled as recorded
playback progress, not cumulative watch time: the current watch-history schema
stores one current record per user and title plus the latest playhead position.
Popular-content rankings and the watch-history total therefore measure distinct
history records, not every replay or playback session.

## Running and verification

```sh
cd backend
php artisan serve
php artisan route:list --path=admin
php artisan test
vendor/bin/pint --test
```

Do not seed production with development sample data. No schema migrations are
required for this administration stage.

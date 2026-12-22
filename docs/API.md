# Cineverse API

Base URL: `http://localhost:8000/api/v1`

All successful mutations and reads use JSON. Pagination resources contain `data`, `meta`, and `message` where applicable.

## Authentication

Cineverse uses first-party Sanctum SPA session cookies. Before browser login, initialize the CSRF cookie:

```http
GET /sanctum/csrf-cookie
```

The Next.js origin must be included in `CORS_ALLOWED_ORIGINS` and `SANCTUM_STATEFUL_DOMAINS`. Authentication requests must send credentials.

### Register

```http
POST /api/v1/auth/register
Content-Type: application/json

{
  "name": "Example User",
  "email": "user@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

### Login

```http
POST /api/v1/auth/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123"
}
```

### Logout

```http
POST /api/v1/auth/logout
```

### Current user

```http
GET /api/v1/auth/me
```

### Update profile

```http
PATCH /api/v1/auth/profile
Content-Type: application/json

{
  "name": "Updated Name",
  "email": "updated@example.com"
}
```

## Public catalog

| Method | Endpoint | Parameters |
|---|---|---|
| GET | `/movies` | `q`, `genre`, `genre_slug`, `year`, `country`, `sort`, `page`, `per_page` |
| GET | `/movies/{movie}` | Movie UUID or slug |
| GET | `/movies/{movie}/reviews` | `page`, `per_page` |
| GET | `/series` | `q`, `genre`, `genre_slug`, `year`, `sort`, `page`, `per_page` |
| GET | `/series/{series}` | Series UUID or slug |
| GET | `/series/{series}/seasons` | - |
| GET | `/series/{series}/seasons/{season}/episodes` | `page`, `per_page` |
| GET | `/series/{series}/reviews` | `page`, `per_page` |
| GET | `/genres` | - |
| GET | `/genres/{genre}` | Genre UUID or slug |
| GET | `/search?q=...` | `limit` from 1 to 50 |

Movie and series sorting values are `release_date`, `rating`, and `popularity`.

Search response shape:

```json
{
  "data": {
    "movies": [],
    "series": []
  },
  "meta": {
    "query": "amber",
    "limit": 12
  },
  "message": "Search completed successfully"
}
```

## Authenticated user endpoints

### Watch history and playback

Playback is public only for published movies or published episodes whose Cloudflare Stream asset has finished processing. Requesting a playback session returns a signed player URL with a one-hour expiry. Provider IDs, account credentials, and upload URLs are not part of public catalog responses.

When `VIDEO_STREAM_DRIVER=local`, playback returns an HTML5 stream URL and no signed expiry. The stream endpoint supports HTTP Range requests and rejects unpublished content and missing private files.

```http
GET /api/v1/videos/{video_asset}/playback
```

Playback is rate-limited to 30 requests per minute per client. Unpublished, unready, or missing assets return `404`; provider configuration or upstream failures return `503` or `502`.

### Watchlist

```http
GET /api/v1/user/watchlist
POST /api/v1/user/watchlist
DELETE /api/v1/user/watchlist/{id}
```

Create for a movie:

```json
{
  "movie_id": "uuid"
}
```

Create for a series:

```json
{
  "series_id": "uuid"
}
```

### Watch history

```http
GET /api/v1/user/history
POST /api/v1/user/history
PATCH /api/v1/user/history/{id}
```

Track a movie:

```json
{
  "movie_id": "uuid",
  "position_seconds": 125,
  "duration_seconds": 600,
  "completed": false
}
```

Track an episode with `episode_id` instead of `movie_id`.
Progress saves from the player are throttled to meaningful position changes and are sent on pause and completion. `duration_seconds` is included when the player reports a duration.

### Account management

| Method | Endpoint | Purpose |
|---|---|---|
| PATCH | `/auth/password` | Change password using the current password |
| DELETE | `/auth/account` | Soft-delete the authenticated account after password confirmation |
| GET | `/user/reviews` | List the authenticated user's reviews |
| PATCH | `/reviews/{review}` | Update the owner's review |
| DELETE | `/reviews/{review}` | Delete the owner's review |
| DELETE | `/user/history/{history}` | Remove a watch-history item |

### Advertising and public settings

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/advertisements/placement/{slug}?locale=en` | Return active direct or provider-bound campaign metadata |
| POST | `/advertisements/{advertisement}/impression` | Record an idempotent visible impression |
| GET | `/advertisements/{advertisement}/click` | Record a click and redirect to the stored advertiser destination |
| GET | `/settings/public` | Return allowlisted public website settings |

Impression requests require a UUID `event_id`. Campaign providers remain direct, AdSense, or IMA; AdSense and IMA scripts are not loaded unless separately configured and consented.

### Administration video uploads

These endpoints require an authenticated user with the Super Admin, Admin, or Content Manager role. They are for the Filament upload UI; ordinary users cannot create or inspect upload sessions.

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/admin/video-assets/content-options?type=movie&q=...` | Search assignable movies or episodes (`type` is `movie` or `episode`) |
| POST | `/admin/video-assets/local-uploads` | Upload a local development video as multipart form data |
| POST | `/admin/video-assets/uploads` | Create a Cloudflare direct TUS upload session and asset record |
| GET | `/admin/video-assets/{id}/upload-session` | Retrieve the encrypted, resumable upload URL |
| GET | `/admin/video-assets/{id}/status` | Read administrative processing status |
| POST | `/admin/video-assets/{id}/complete` | Mark the client upload complete; webhook confirms readiness |
| POST | `/admin/video-assets/{id}/retry` | Create a new session for a failed upload |
| POST | `/admin/video-assets/{id}/refresh` | Synchronize status and available Cloudflare captions |
| DELETE | `/admin/video-assets/{id}` | Super Admin only; delete the provider asset and soft-delete its record |

Create an upload session with metadata only. The browser then sends the video directly to Cloudflare via TUS; video bytes are not proxied through Laravel.

```http
POST /api/v1/admin/video-assets/uploads
Content-Type: application/json

{
  "name": "Community short film",
  "assetable_type": "movie",
  "assetable_id": "movie-uuid",
  "file_name": "community-short.mp4",
  "file_type": "video/mp4",
  "file_size": 73400320
}
```

The session response includes a one-time `upload_url` for the authenticated admin UI. Treat it as a capability URL; never log or persist it in browser storage. The server stores it encrypted to support resuming the same upload.

Cloudflare posts status events to `POST /api/v1/webhooks/cloudflare/stream`. The endpoint verifies `Webhook-Signature` against the raw body, rejects stale signatures, and is idempotent. Set the webhook signing secret in the backend environment.

### Reviews

```http
POST /api/v1/reviews
```

```json
{
  "movie_id": "uuid",
  "rating": 8.5,
  "body": "A polished fictional title."
}
```

Use `series_id` instead of `movie_id` for series reviews. One approved or pending review is allowed per user and title.

## Validation and errors

Validation failures return HTTP `422` with Laravel's standard `errors` object. Authentication failures return `401`, ownership/role failures return `403`, missing published resources return `404`, and malformed or duplicate submissions return `422`.

# Cineverse video streaming

## Architecture

`VIDEO_STREAM_DRIVER=local` is the default for development. Local uploads are stored in Laravel's private `video-assets` disk. Playback uses the HTML5 player with HTTP Range delivery. Set `VIDEO_STREAM_DRIVER=cloudflare` to restore direct TUS uploads and signed Cloudflare playback.

Cineverse stores only video-provider metadata in `video_assets`; large files are sent from the Filament browser page directly to Cloudflare Stream. Laravel creates the direct creator upload resource, stores its upload URL encrypted, and returns it only to an authorized admin so TUS can upload and resume the same file. The signed Cloudflare playback token is generated on demand and is never persisted.

Movies and episodes expose a `playback_video_id` only when the attached Cloudflare asset is ready. Playback additionally checks the movie or the episode, season, and parent series publication state before creating a short-lived token.

## Configuration

Set these backend values in `backend/.env`:

```dotenv
CLOUDFLARE_ACCOUNT_ID=
CLOUDFLARE_STREAM_API_TOKEN=
CLOUDFLARE_STREAM_CUSTOMER_SUBDOMAIN=customer-<code>.cloudflarestream.com
CLOUDFLARE_STREAM_WEBHOOK_SECRET=
CLOUDFLARE_STREAM_MAX_UPLOAD_BYTES=21474836480
CLOUDFLARE_STREAM_MAX_DURATION_SECONDS=21600
```

The API token needs Stream read and edit permissions. Configure Cloudflare's Stream webhook to call:

```text
https://<public-backend-host>/api/v1/webhooks/cloudflare/stream
```

Use the webhook signing secret Cloudflare provides; the receiver validates the raw request body and a five-minute signature timestamp window. Never put Cloudflare API credentials or webhook secrets in the frontend environment.

For local development, the Next.js origin and Laravel admin host must be stateful Sanctum domains, and the frontend origin must be allowed by credentialed CORS. The sample `.env.example` contains both local hosts. A real Cloudflare webhook needs a publicly reachable HTTPS backend or a secure development tunnel.

## Upload and processing

Open **Admin → Media → Video Assets → Upload video**, assign the title to a movie or episode, and select a supported video file. The browser creates a TUS upload with 10 MiB chunks and retry support; pause/resume can continue from the encrypted upload URL with the same original file. If a session expires, the admin can create a retry session. The failed asset remains in the database for traceability.

Cloudflare status is updated from signed webhooks and can be refreshed manually from the Filament asset table. A video is playback-ready only when all three values agree: provider state `ready`, `readyToStream: true`, and completion percentage `100`. Repeated or older events do not duplicate assets or regress a newer status. Processing errors and dimensions are stored as metadata for admins.

Captions remain Cloudflare-managed. Status refresh reads the provider's caption list; the Cloudflare player exposes its caption control only when Cloudflare has ready text tracks. No guessed subtitle URLs are generated.

## API behavior

- `GET /api/v1/videos/{videoAsset}/playback` is public and rate-limited. It issues a signed player URL valid for one hour only for published, ready content.
- `/api/v1/admin/video-assets/*` requires a signed-in Super Admin, Admin, or Content Manager session. Permanent remote deletion is Super Admin only and is blocked while assigned content remains published.
- `POST /api/v1/webhooks/cloudflare/stream` requires a valid `Webhook-Signature`.
- Existing `/api/v1/user/history` routes receive progress periodically and on pause/end for signed-in viewers. Guests can watch published content but do not create history.
- The frontend's `/[locale]/watch/[videoAssetId]` route is available in English, Russian, and Armenian, and includes episode/season selection and adjacent episode navigation.

## Safe setup and verification

Apply the forward-only migration to the configured database; do not use `migrate:fresh` against development data:

```bash
cd backend
php artisan migrate
php artisan test
vendor/bin/pint --test
npm run build
```

Frontend checks:

```bash
cd frontend
npm test
npm run lint
npm run typecheck
npm run build
```

Feature tests use SQLite in memory and fake all Cloudflare HTTP calls; no provider request or real video is needed.

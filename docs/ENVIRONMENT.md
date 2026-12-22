# External services and environment variables

## Required for local development

```dotenv
# backend/.env
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:3000
VIDEO_STREAM_DRIVER=local
VIDEO_LOCAL_DISK=video-assets
VIDEO_LOCAL_MAX_UPLOAD_BYTES=21474836480
VIDEO_LOCAL_ALLOWED_MIME_TYPES=video/mp4,video/quicktime,video/webm,video/x-matroska,video/x-m4v,video/mpeg,video/ogg
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cineverse
DB_USERNAME=cineverse
DB_PASSWORD=change-me

SANCTUM_STATEFUL_DOMAINS=localhost:3000,127.0.0.1:3000,localhost:8000,127.0.0.1:8000
SESSION_DOMAIN=localhost

CLOUDFLARE_ACCOUNT_ID=
CLOUDFLARE_STREAM_API_TOKEN=
CLOUDFLARE_STREAM_CUSTOMER_SUBDOMAIN=
CLOUDFLARE_STREAM_WEBHOOK_SECRET=
CLOUDFLARE_STREAM_MAX_UPLOAD_BYTES=21474836480
CLOUDFLARE_STREAM_MAX_DURATION_SECONDS=21600

REDIS_HOST=127.0.0.1
REDIS_PORT=6379

ADSENSE_CLIENT_ID=
GOOGLE_IMA_AD_TAG_URL=
```

```dotenv
# frontend/.env.local
NEXT_PUBLIC_API_URL=http://localhost:8000/api/v1
NEXT_PUBLIC_SITE_URL=http://localhost:3000
```

No Cloudflare or advertising credentials are included by default. Configure a Cloudflare API token with Stream read/edit access, the account ID, the `customer-<code>.cloudflarestream.com` player host, and the webhook signing secret before using uploads or playback. The webhook URL must be publicly reachable over HTTPS. The backend rejects upload and signing operations until required values are configured. Advertising provider identifiers are separate from locally counted impressions and clicks.

## Video provider selection

The default development driver is `VIDEO_STREAM_DRIVER=local`. Local files are stored in Laravel's private `video-assets` disk and are never copied to Cloudflare. Set `VIDEO_STREAM_DRIVER=cloudflare` only after configuring all Cloudflare Stream values. The player and public playback contract switch automatically.

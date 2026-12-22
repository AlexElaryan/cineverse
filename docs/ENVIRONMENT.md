# External services and environment variables

## Required for local development

```dotenv
# backend/.env
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:3000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cineverse
DB_USERNAME=cineverse
DB_PASSWORD=change-me

SANCTUM_STATEFUL_DOMAINS=localhost:3000
SESSION_DOMAIN=localhost

CLOUDFLARE_ACCOUNT_ID=
CLOUDFLARE_STREAM_API_TOKEN=
CLOUDFLARE_STREAM_CUSTOMER_SUBDOMAIN=
CLOUDFLARE_STREAM_WEBHOOK_SECRET=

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

No Cloudflare or advertising values are included by default. The backend must reject upload and signing operations until the corresponding credentials are configured. Advertising provider identifiers are separate from locally counted impressions and clicks.

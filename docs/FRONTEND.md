# Cineverse frontend

## Internationalization

The frontend uses `next-intl` with locale-prefixed routes:

- `/en`
- `/ru`
- `/hy`

Translations are stored in `messages/en.json`, `messages/ru.json`, and `messages/hy.json`.

`i18n/routing.ts` defines supported locales and English as the default.
`i18n/request.ts` loads the locale dictionary.
`proxy.ts` redirects and preserves locale-prefixed URLs.

Language selection updates the `NEXT_LOCALE` cookie and replaces the first URL segment while preserving the current path and query string.

## API integration

The shared fetch client is [frontend/lib/api.ts](/home/arnology/Documents/cineverse/frontend/lib/api.ts).

Catalog services are in [frontend/services/catalog.ts](/home/arnology/Documents/cineverse/frontend/services/catalog.ts).
Authentication uses [frontend/services/auth.ts](/home/arnology/Documents/cineverse/frontend/services/auth.ts).
Watchlist and history use [frontend/services/user.ts](/home/arnology/Documents/cineverse/frontend/services/user.ts).

Browser authentication requests use `credentials: "include"` and initialize `/sanctum/csrf-cookie` before login, registration, and logout. Mutating requests send Laravel's `X-XSRF-TOKEN` cookie as a CSRF header.

## Playback

Published movie and episode resources include `playback_video_id` only when a ready Cloudflare Stream asset exists. The localized `/[locale]/watch/[videoAssetId]` page requests a short-lived signed player URL and uses Cloudflare's React Stream Player SDK for media events, captions, and standard quality/playback controls.

With `VIDEO_STREAM_DRIVER=local`, the player receives `player_type: "html5"` and uses the private Range-enabled stream endpoint. Cloudflare remains the player when `player_type: "cloudflare"`.

Authenticated viewers save progress through the existing watch-history API. The home page's Continue Watching section uses real incomplete history records; guests do not see that section.

## Tests and checks

```bash
cd frontend
npm test
npm run lint
npm run typecheck
npm run build
```

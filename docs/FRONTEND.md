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

Browser authentication requests use `credentials: "include"` and initialize `/sanctum/csrf-cookie` before login, registration, and logout.

## Not yet connected

The backend does not expose video assets in public movie or series resources. The UI therefore does not create fake playback controls. Cloudflare playback and watch-progress controls should be integrated after that asset API is implemented.

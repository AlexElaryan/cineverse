# Architecture

## System boundary

Next.js is responsible for public rendering, SEO metadata, navigation, search UI, user-facing forms, and accessible streaming controls. Laravel is the system of record for authentication, authorization, content, watch state, analytics, advertisements, and Cloudflare integration.

The frontend communicates with the backend through JSON REST endpoints under `/api/v1`. Browser authentication uses secure HTTP-only Sanctum cookies for same-site deployments; for cross-site deployments, configure a separate proxy or an appropriately hardened token flow. Authentication tokens must never be persisted in `localStorage`.

## Deployment model

- Next.js: server rendering and static rendering, deployed on a Node or compatible edge platform.
- Laravel: PHP-FPM or FrankenPHP behind Nginx.
- MySQL: primary transactional database.
- Redis: cache, queues, and optional session storage.
- Cloudflare Stream: licensed/adaptive video delivery.
- Filament: protected Laravel admin panel at `/admin`.

## Backend organization

- `routes/api.php`: versioned route registration.
- `app/Http/Controllers/Api/V1`: thin REST controllers.
- `app/Http/Requests`: backend validation.
- `app/Http/Resources`: stable JSON representations.
- `app/Services`: Cloudflare, catalog, and watch-state business logic.
- `app/Policies`: authorization.
- `app/Models`: Eloquent relationships.

## Frontend organization

- `app/`: routes and layouts.
- `components/`: reusable public and media components.
- `lib/`: API client, environment parsing, and utilities.
- `types/`: API and domain TypeScript types.
- `hooks/`: debounced search and user-state hooks.
- `services/`: endpoint-specific API calls.

## Security boundaries

Cloudflare account credentials remain only in Laravel environment variables. Signed playback URLs are created by Laravel and short-lived. Upload completion is processed through a signature-verified webhook. Public catalog endpoints are cacheable; private watchlist/history endpoints require Sanctum and policies.

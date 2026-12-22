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

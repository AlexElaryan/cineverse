# Initial database schema

## Core relationships

- `roles` many-to-many `users` through `role_user`.
- `users` has many `watch_history`, `watchlists`, `reviews`, and `ad_events`.
- `genres` many-to-many `movies` through `movie_genre`.
- `genres` many-to-many `series` through `series_genre`.
- `movies` has many `video_assets` and `reviews`.
- `series` has many `seasons`; each season has many `episodes`.
- `episodes` has many `video_assets` and `watch_history` rows.
- `ad_placements` has many `advertisements`; `ad_events` belongs to an advertisement and optional placement.
- `website_settings` stores one versioned key/value setting per row.

## Tables

| Table | Purpose |
|---|---|
| users | Accounts and soft-deleted profiles |
| roles | Super Admin, Admin, Content Manager |
| role_user | Role assignment |
| genres | Dynamic category metadata |
| movies | Film metadata and publication state |
| series | Series metadata and publication state |
| seasons | Ordered seasons |
| episodes | Episode metadata and ordering |
| movie_genre | Movie/category junction |
| series_genre | Series/category junction |
| video_assets | Provider-neutral video provider and provider ID |
| watch_history | User position and completion per movie/episode |
| watchlists | Saved movies and series |
| reviews | Ratings and moderated text |
| ad_placements | Named inventory locations |
| advertisements | Campaign and creative configuration |
| ad_events | Impression/click tracking |
| website_settings | Runtime configuration |

## Identity and constraints

Movies and series use UUIDs plus unique slugs for SEO-friendly public URLs. Provider IDs are stored in `video_assets`, never media files. Unique constraints prevent duplicate watch history, watchlist entries, and category assignments. Soft deletes apply to user-facing content and accounts where restoration or moderation is useful.

## Implemented relationships

- `Movie` belongs to many `Genre` records through `movie_genre`.
- `Series` belongs to many `Genre` records through `series_genre`.
- `Series` has many `Season`; `Season` has many `Episode`.
- `Movie` and `Episode` have many provider-neutral `VideoAsset` records through polymorphic associations.
- `User` has many watch history, watchlist, and review records.
- `User` belongs to many `Role` records through `role_user`.
- `Movie` and `Series` have polymorphic watchlist and review associations.
- `AdPlacement` has many `Advertisement` and `AdEvent` records.

# Cineverse Streaming Platform

Cineverse is a monorepo for a legally licensed movie and TV streaming platform.

## Applications

- `frontend/`: Next.js 16 App Router, React 19, TypeScript, Tailwind CSS 4, shadcn/ui, and Lucide.
- `backend/`: Laravel 13 REST API, Sanctum authentication, Eloquent ORM, and Filament 5 administration.

## Stage status

- [x] Project inspection
- [x] Next.js and Laravel scaffolding
- [x] Sanctum and Filament installation
- [ ] Initial database schema
- [ ] Versioned public API
- [ ] Authentication
- [ ] Catalog and media pages
- [ ] Cloudflare Stream
- [ ] Admin resources
- [ ] Advertising

## Local development

```bash
# Frontend
cd frontend
npm install
npm run dev

# Backend
cd backend
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

The frontend is served at `http://localhost:3000`. The Laravel API is served at `http://localhost:8000/api/v1`, and Filament is available at `http://localhost:8000/admin`.

With Docker:

```bash
docker compose up --build
```

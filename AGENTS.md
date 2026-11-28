# Himaka Logistik (Laravel 13)

Laravel 13 / PHP ^8.3 landing site for HIMATIF practicum paper/module ordering. Currently frontend-only: static Blade views + Tailwind v4 design tokens; no DB-backed features yet.

## Commands

- Setup: `composer setup` (install, env, key, migrate, `npm install --ignore-scripts`, build)
- Dev: `composer dev` (runs `php artisan dev`)
- Test: `composer test` (config:clear + phpunit). Single file/filter: `php artisan test tests/Feature/ExampleTest.php` or `--filter=Name`
- Lint: `vendor/bin/pint` (format) / `vendor/bin/pint --test`
- Frontend: `npm run dev`, `npm run build`

## Architecture

- Routes: `routes/web.php` → `/`, `/beranda`, `/alur-pemesanan` (all `Route::view`).
- Views: `resources/views/pages/*.blade.php` extend `layouts.landing`; partials in `resources/views/partials/landing`.
- Design tokens (colors, spacing, fonts) live in `resources/css/app.css` `@theme`; use token classes (e.g. `bg-surface-canvas`, `text-text-primary`, `font-body-lg`).
- `layouts.app` is a bare/incomplete layout (body only) — use `layouts.landing`.
- `BerandaController` exists but is unused; routes use `Route::view`.

## Gotchas

- `.env.example` sets `DB_CONNECTION=Mysql` (capitalized) → invalid connection key; use `mysql` or `sqlite`. `.env` leaves `DB_CONNECTION` commented (defaults to sqlite).
- `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` default to `database` → run migrations before serving locally; tests override to array/sync and sqlite `:memory:`.
- `.npmrc` has `ignore-scripts=true`; `npm install` will not build — run `npm run build` explicitly.
- `routes/web.php` imports `BerandaController` without using it; Pint flags the unused import plus missing final newline.
- `/` now renders `pages.beranda` (root route added); `ExampleTest` passes.
- Vite config declares `Instrument Sans` but layout/CSS use `Plus Jakarta Sans` loaded via Google Fonts.
- Header nav label reads "Berand" (typo) in `partials/landing/header.blade.php`.
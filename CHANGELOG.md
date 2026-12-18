# Changelog

All notable changes to PHP Palm. Versions follow the tags on
[GitHub](https://github.com/ShoaibShokat03/php-palm/tags) and
[Packagist](https://packagist.org/packages/php-palm/project).

## [0.5.0] - 2026-12-18

### Added
- Mobile layout that works like an app: bottom tab bar with icons (safe-area aware), compact header,
  44px touch targets, tables with `.table-list` become list rows, sticky chip strip on `/demo`.
- Home page install card with Composer and GitHub tabs; every command has a Copy button, plus Copy all.
  `palm.js` adds `data-copy` (clipboard with a fallback for http) and accessible `[data-tabs]`.
- `palm` launcher in the project root: `php palm serve` on any system, `./palm serve` on macOS/Linux,
  `palm serve` in Windows CMD (`palm.bat`). The home page shows `palm serve`.
- Palm icon set in `src/assets/icons/` (SVG and ICO favicon, 192/512 app icons, Apple touch icon); the
  header uses the same palm mark. `palm make frontend` copies the icons.
- PWA settings `pwa_theme_color`, `pwa_background_color`, `pwa_icons` (optional; old defaults unchanged).

### Changed
- Calmer design: plain header (no gradient), system fonts (no Google Fonts request), feature rows instead of
  icon tiles, no eyebrow labels on pages. GitHub link in the header and footer.
- Generator stubs (`app/scripts/stubs/frontend`) match the new design.

### Fixed
- The PWA code no longer adds `theme-color #000000` and a missing `apple-touch-icon` over the layout's tags.
- `og:site_name` came out as "PHP Palm" on every site; it now uses `'name'` from the config. The
  `theme-color #10b981` tag is only added when `'theme_color'` is set.

## [0.4.0] - 2026-12-18

### Added
- Page router (`app/Palm/PageRouter.php`, `app/Palm/assets/router.js`): links and GET forms swap `<main>`
  without a reload; prefetch on hover, press, focus and idle; cached pages show at once and are refreshed in
  the background, updating only what changed. Added to every page automatically and served at
  `/_palm/router.js`. Opt-in with `'page_router' => true` (on in the starter); options `page_router_exclude`,
  `page_router_revalidate`, `page_router_prefetch`.
- View scripts re-added by the core carry `data-palm-page-script`, so the router runs them per page.
- `palm.js` closes the mobile menu and open modals when the router changes the page.

## [0.3.1] - 2026-12-18

### Documentation
- README: correct install command (`composer create-project php-palm/project`), PHP 8.1+, how to run the
  CLI (`php app/scripts/palm.php`, or `palm` on Windows), database on/off, starter pages, project structure.
- DOCS: CLI tables match the real commands (`palm make module`, `palm serve [port]`, `palm setup`,
  `palm db:seed [Name]`...), page routes, UI styles and components, modals, forms, `Page::` SEO API,
  class-based seeders, CSRF and API protection settings, configuration and `.env` keys.
- New `CHANGELOG.md`. `MISSING.md`: migrations and seeders marked as done.

## [0.3.0] - 2026-12-18

### Added
- New UI in `src/assets/palm.css` and `palm.js`: flat design with no box shadows, the Palm emerald and
  amber colours with WCAG AA text contrast, light and dark themes, mobile menu, accessible modals.
- `/demo` is a live gallery of every UI component with its code; the Users CRUD page is redesigned and
  asks before deleting.
- `palm make frontend` creates the same design from `app/scripts/stubs/frontend/`.
- `DATABASE_ENABLED` in `config/.env` (off by default). While it is off, `/users` serves sample users from
  `database/data/users.json`; `App::databaseEnabled()` reports the mode.
- `palm setup` / `app/scripts/setup.php` (run by `composer create-project`): creates `config/.env` from
  `config/.env.example`, the storage folders and, when the database is on, the database, tables and an admin user.
- `users` table migration, `DatabaseSeeder`, and a working `palm db:seed [Name]`.
- `App\Core\Security\RequestGuard`: CSRF and same-site check for every frontend write request; `/api/*`
  admin-only by default (`api_public_routes`, `api_protection`, `csrf_except`, `csrf_failure`,
  `trusted_proxies` in `config/app.config.php`).

### Changed
- `Request::get()/input()/all()` read `$_GET` / `$_POST` live.
- `palm serve`: block-letter banner restored, aligned boxes, one readable line per request.
- Pagination component and the debug error page use the theme colours and no shadows.
- `config/.env` is no longer in the repository; use `config/.env.example`.

### Fixed
- Blueprint: column `->unique()` creates a unique key.
- Db: affected rows are tracked for writes; a clear error when the database is off.
- DatabaseQueue: a job is claimed atomically, so two workers never run the same job.
- Cache: Redis and Memcached are used only when their server answers.
- Query cache invalidation after writes.
- PWA service worker no longer fails to install when a pre-cache file is missing.

### Upgrading an existing site from 0.2.x
- Copy `app/` and `index.php`. Forms keep working because the CSRF token is added automatically, but
  plain HTML forms posted from another site, and webhooks, need an entry in `csrf_except`.
- Public API routes (used by visitors who are not admins) must be listed in `api_public_routes`.
- Add `DATABASE_ENABLED=true` to `config/.env` if your code expects a database (a missing key means on).

## [0.2.3] and earlier
See the [commit history](https://github.com/ShoaibShokat03/php-palm/commits/main).

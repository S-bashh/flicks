# FLICKS

A movie and TV discovery platform built with PHP 8 and MySQL/MariaDB. Visitors browse paginated catalogues, watch trailers, and save titles to a watchlist. Movie and series pages include a disabled **Download** button marked "Coming Soon!". FLICKS stores metadata and does not host video files.

## Quick start (XAMPP)

1. Extract to `htdocs/cinemora/`, start Apache and MySQL.
2. phpMyAdmin → Import `database/cinemora.sql` (it creates the `cinemora` database).
3. Copy `.env.example` to `.env`; set `DB_USER`/`DB_PASS` if needed. Keep `APP_URL=http://localhost/cinemora/public`.
4. Open <http://localhost/cinemora/public/> and create your account.
5. Promote your account to Super Administrator by running the SQL in [`docs/INSTALL.md`](docs/INSTALL.md#sign-in-to-the-administration-area) in phpMyAdmin. The schema deliberately contains no shared default admin account.

Full steps and troubleshooting: [`docs/INSTALL.md`](docs/INSTALL.md).


## What is included

**Public site**: home with featured hero and configurable rows · paginated movie and TV catalogues · detail pages with trailer dialog, cast, seasons and episodes · genre pages · search with live suggestions and alternative-title matching · About and Contact · SEO (clean URLs, canonical, Open Graph, JSON-LD, XML sitemap, robots.txt) · responsive dark UI with a dedicated mobile tab bar. Privacy, terms, and content-removal pages are currently unpublished.

**Accounts**: registration, login with throttling, password reset, email verification (when SMTP is set), watchlist, saved movies/shows, recently viewed, search history, settings, password change, account deletion.

**Administration** (Super Administrator / Administrator / Content Manager): dashboard with system checks · movies, TV shows, seasons, episodes · poster/backdrop uploads · genres · TMDB import (automatically published; duplicates skipped) · users and roles with escalation guards · settings · homepage sections and hero · inbox for messages and removal requests · activity log.

**Engineering**: MVC with repositories and services · prepared statements everywhere · CSRF, CSP, session hardening, upload re-encoding · file or Redis cache and sessions · hourly maintenance job · environment-based configuration · tested on Apache (three layouts) and nginx + PHP-FPM.

## Documentation

| | |
|---|---|
| [`docs/INSTALL.md`](docs/INSTALL.md) | Requirements, XAMPP install, credentials, optional features, troubleshooting |
| [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) | Shared hosting and VPS deployment, production checklist, shared-hosting → VPS migration, scaling (with measured numbers and limits) |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Structure, request flow, permissions, security model, database, caching, decisions and limitations |
| [`docs/TESTING.md`](docs/TESTING.md) | Automated tools, what was verified, what was **not**, manual checklist |
| [`docs/PROGRESS.md`](docs/PROGRESS.md) | Build log by milestone |
| `docs/deploy/` | nginx, Apache, cron and php.ini samples |

## Honest status

Everything above was built and exercised on a real database and web servers (see `docs/TESTING.md`). Please read the list of things that were **not** verified before launch: in particular, nothing has been opened in a real browser or on a phone, TMDB was tested only against a mock, and the legal pages are templates that need professional review. "Scalable to millions of users" describes what the architecture allows with infrastructure upgrades, not a tested capacity.

## Commands

```
php tests/run.php                       # unit checks
tests/smoke.sh https://your-site        # post-deployment smoke test
php bin/cron.php                        # maintenance (schedule hourly)
./bin/build-assets.sh                   # rebuild minified CSS/JS (needs Node.js)
```
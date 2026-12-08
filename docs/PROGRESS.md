# FLICKS progress

All six milestones are complete. See `docs/TESTING.md` for the verification ledger and the list of things not verified.

| Milestone | Status |
|---|---|
| 1. Skeleton: structure, config, router, DB layer, schema + seed, design tokens, home page | Done |
| 2. Public catalogue: movies, TV, details, genres, search, safe outbound-link flow | Done |
| 3. Auth and user dashboard | Done |
| 4a. Admin: RBAC, dashboard, movies CRUD + uploads, genres, download links | Done |
| 4b. Admin: TV shows/seasons/episodes, users and roles, settings, featured content, homepage sections, activity log page | Done |
| 5. TMDB integration (the safe redirect and click tracking already shipped in M2) | Done (tested against a mock, not the live service) |
| 6. SEO, legal pages, contact + removal requests, inbox, Redis driver, cron, asset build, docs, deployment testing, final ZIP | Done |

## Milestone 1 notes
- 33 tables in `database/cinemora.sql`, including seed RBAC, genres and fictional sample content (no download links).
- The schema no longer seeds a shared administrator account; create and promote the first administrator during installation.
- Included but not yet wired to routes: Csrf, Session, Cache, CsrfMiddleware.


## Milestone 2 notes
- Routes: `/movies`, `/movies/{slug}`, `/tv-shows`, `/tv-shows/{slug}?season=N`, `/genre/{slug}`, `/search`, `/search/suggest`, `/go/{movie|episode}/{id}` (+ POST `/continue`).
- Outbound links: visitors only ever reference an internal ID. The URL is read from the DB, re-validated (http/https only, no credentials), shown on a confirmation page, then reached via a CSRF-protected POST with a 303. Clicks are counted in a transaction; the UI says "click", never "download".
- Links with invalid stored URLs are hidden from public pages.
- Search: FULLTEXT (words of 3+ letters) plus prefix LIKE; all input parameterised; stop-words and wildcards handled.
- Image convention: `uploads/x.webp` = local, `/x.jpg` = TMDB path, `https://...` = absolute.
- Not yet built: recently viewed and watchlist buttons (need login, Milestone 3); sitemap, robots.txt and static pages (Milestone 6).
- Verified against MariaDB 10.11: all routes, filters, pagination bounds, SQLi/XSS probes, CSRF on the outbound POST. 32 unit checks in `php tests/run.php`.

## Milestone 3 notes
- Routes: `/register`, `/login`, `POST /logout`, `/forgot-password`, `/reset-password/{token}`, `/verify-email/{token}`, `/resend-verification`, `/account` (+ `/watchlist`, `/recent`, `/settings`, `/password`, `/delete`), `POST /watchlist/toggle`.
- Sessions: HttpOnly, SameSite=Lax (Secure when `SESSION_SECURE=true`), strict mode, ID regenerated on login and password change, bound to a User-Agent hash. The user row is re-read every request, so suspending or deleting an account ends its session immediately.
- Passwords: Argon2id (bcrypt fallback), rehash on login, 10+ chars with a letter and a non-letter, common-password and username checks. Login timing is equalised for unknown accounts.
- Throttling: 5 failed logins per account and 20 per IP per 15 minutes (DB-backed); reset requests limited to 3 per hour per address.
- Reset/verification tokens: 32 random bytes, only the SHA-256 hash is stored, single use, 1 h (reset) / 24 h (verify). Unknown emails get the same generic response.
- Mail: minimal SMTP client (plain, STARTTLS, SSL). With no `SMTP_HOST` set locally, mail is written to `storage/logs/mail.log` and new accounts are auto-verified. Production requires SMTP and never logs message bodies or reset links.
- Forced password changes remain available for accounts flagged by an administrator.
- The last Super Administrator cannot delete their own account.
- Sensitive events are written to `activity_logs` (login, failed login, throttle, logout, register, verify, reset, password/profile change, deletion).
- Watchlist button works with or without JavaScript; the redirect target is rebuilt from the database (no open redirect).
- Verified: 40+ live checks against MariaDB (forced change, policy, session regeneration, CSRF, throttle at attempt 6, reset single-use, suspension, deletion cascade, SMTP delivery to a local fake server). The STARTTLS/SSL paths and a real provider are untested here.
- Not yet built: admin area and role-based gates (Milestone 4), registration throttling per IP (use Cloudflare rate limiting in production), "log out other devices".

## Milestone 4a notes
- Admin routes live under `/admin`. Every route needs sign-in plus a permission; every POST needs a CSRF token. Anonymous users are redirected to login, non-staff users get a 404 (the area is not advertised), staff without the permission get a 403. Super Administrators implicitly hold every permission.
- Roles seeded: Super Administrator (all), Administrator (content, links, users, settings, logs, metadata), Content Manager (content, links, metadata). Permission checks are in `Auth::can()` and the `RequirePermission` middleware (`Class:permission` syntax in routes).
- Movies: full CRUD, genres (checkboxes), cast (`Name | Character` lines, people de-duplicated by name), trailer (YouTube URL or ID, normalised to the 11-char ID), TMDB image paths, status draft/published/archived. The slug is generated once and never changes unless an admin edits it. Saves run in a transaction. Caches are flushed on change.
- Uploads: max 5 MB, MIME sniffed with `finfo`, dimensions checked, then re-encoded with GD to WebP (JPEG fallback) with a random 32-hex filename. Re-encoding removed an appended PHP payload in testing. Files are deleted when replaced or when the movie is deleted, and only paths matching a strict pattern can be deleted. `public/uploads/.htaccess` disables PHP execution.
- Download links: http(s) only, no credentials, no localhost/private/reserved IPs, optional domain allow-list (`link_domain_allowlist` in `website_settings`, subdomains allowed, look-alike domains rejected), resolution/size/format validated, a rights-attestation checkbox is required, `http://` links save with a warning. Admins can enable/disable, edit (fix broken links) and delete; click counts are shown. Public pages never include the real URL and hide disabled or invalid links.
- Dashboard: totals, a server-rendered SVG chart of outbound-link clicks for 14 days (with a text alternative), recent content, recent activity (only for users with `logs.view`).
- Audit: movie/link/genre create, update, delete, enable, disable are logged. Log details store the destination host, never the full URL.
- Known limits: the generic delete confirm uses a JavaScript `confirm()`; the admin pages have not been checked in a real browser.

## Milestone 4b notes
- Movies and TV shows share one admin repository (`AdminTitleRepository`) and one service (`TitleAdminService`); the type selects a fixed column map. Shared form logic (image field, cast lines, dates) is in `TitleForm`.
- TV: create/edit/delete shows; seasons (0 = Specials) and episodes managed on the show's edit page, season tabs via `?season=N`; each episode has its own download sources using the same link panel and validation as movies. Deleting a show/season/episode cascades (seasons, episodes, links, genres, cast) and removes uploaded images.
- Users: search/filter, suspend/activate, require password change, assign roles, delete. Rules live in `UserAdminService`: you cannot act on your own account; only a Super Administrator can change a Super Administrator or Administrator account or grant/remove those roles; role assignment needs `roles.assign`; the last active Super Administrator cannot be suspended, demoted or deleted. Suspension and demotion take effect on the user's next request.
- Settings (`settings.manage`): tagline and contact email (shown in the footer), registration on/off, search history on/off, approved download domains. Only whitelisted keys can be saved. Saving flushes the cache.
- Homepage (`settings.manage`): enable/disable, rename and reorder the six sections; manage the hero list (movies or TV shows, order, active). The hero shows the first active entry that is still published, falling back to the tagline.
- Activity log (`logs.view`): filter by action and username, paginated; details never contain full download URLs.
- "Categories" in the brief are treated as genres (managed in Milestone 4a).
- Verified live on MariaDB: TV/season/episode CRUD and cascades, episode-link click flow, every escalation guard above, role changes taking effect immediately, settings effects (registration closed, history off, allow-list enforced incl. look-alike and suffix-trick domains), homepage/hero behaviour, CSRF rejection on all 18 new POST routes, injection probes on log filters. 98 unit checks.
- Bug found by unit tests during this milestone: a PHP string interpolation (`“$d”`) swallowed the variable in an error message; fixed.
- Not yet built: TMDB import (Milestone 5); sitemap, robots.txt, static/legal pages, contact and removal-request forms (Milestone 6). The admin pages have not been checked in a real browser.

## Milestone 5 notes (TMDB)
- Flow: `/admin/import` (search) -> `/admin/import/{movie|tv}/{id}` (review in the normal edit form, nothing saved) -> POST saves. Imports are saved as **drafts**. Requires the `metadata.import` permission (Content Manager and up).
- Configuration: `TMDB_API_KEY` (v3 key) or `TMDB_READ_TOKEN` (v4 bearer) in `.env`; optional `TMDB_BASE_URL` (must be https, except localhost for a mock). Without a key the import page explains setup and links to manual entry; the rest of the site is unaffected. The key is only used server-side: it was never found in any HTML response, log, cache row, activity log or source file during testing.
- Only a fixed set of read-only endpoints can be requested (`/search/movie|tv`, `/movie/{id}`, `/tv/{id}`, `/tv/{id}/season/{n}`); everything else is rejected before any network call.
- Errors handled with admin-friendly messages and a manual-entry fallback: not configured, bad credentials (401/403), not found, rate limited (429), server errors (one automatic retry), timeouts/connection failures (4 s connect, 10 s total), unreadable JSON, oversized responses.
- Rate limits: a 429 with `Retry-After` <= 2 s is retried once; longer waits are reported (with the number of seconds) and not retried. Each admin is also limited to 40 uncached TMDB requests per minute (cached responses are free).
- Caching: responses are stored in `metadata_cache` (searches 1 h, details and seasons 24 h). Add `?refresh=1` (or "Re-fetch from TMDB") to bypass.
- Duplicates: `tmdb_id` is unique. Re-importing the same TMDB id redirects to the existing record (also if two admins race). A softer warning appears when a same-title, same-year record exists without a TMDB link. The id always comes from the URL, never from the form.
- Mapping: title, original title, overview, release date, runtime, rating, popularity, country, language, director, production companies, top-10 cast, best YouTube trailer, poster/backdrop paths, genres (case-insensitive match; "Sci-Fi & Fantasy" and "Action & Adventure" map to two local genres; unmatched names are listed, not created). All values are sanitised: invalid dates/runtimes become empty, ratings are clamped, image paths must match `/xxxx.jpg`, control characters are stripped, hostile markup is escaped on every page.
- TV: numbered seasons and episodes (titles, descriptions, air dates, runtimes) are imported when the box is ticked; TMDB specials (season 0) are excluded. A failure part-way (for example a 429) keeps the show and the seasons already imported and tells the admin. The importer never overwrites existing seasons or episodes, so it is safe to re-run.
- Images stay on TMDB's CDN (`image.tmdb.org`, allowed in the CSP). TMDB's attribution text appears on the import pages and in the public footer when a key is configured. Check TMDB's current terms and logo requirements before launch.
- Tests: `php tests/run.php` (120 checks incl. mapper and client validation). `python3 tests/support/mock_tmdb.py 8098` is a fake TMDB for local testing: set `TMDB_API_KEY=TESTKEY` and `TMDB_BASE_URL=http://127.0.0.1:8098/3`.
- Verified here against the mock only (cURL and PHP-stream transports): search, caching, all error modes, review/save, tampering, hostile data, duplicates, TV import incl. partial failure and idempotent re-import, permissions, CSRF, budget. **Not verified against the real TMDB service** (no key or internet access here): real payload quirks, real rate-limit headers, and current terms of use.

## Milestone 6 notes (SEO, pages, operations, docs)
- `/robots.txt` and `/sitemap.xml` (index) with `sitemap-pages.xml`, `sitemap-movies-N.xml`, `sitemap-tv-N.xml` (5,000 URLs per file, cached 1 h, flushed on admin changes). Canonical and Open Graph URLs are absolute (set `APP_URL`). JSON-LD: WebSite + SearchAction on home; Movie/TVSeries + BreadcrumbList on detail pages.
- Public static pages currently offered: About and Contact. Privacy, Terms, and copyright/content-removal pages and public removal submission are unpublished; the admin **Inbox** retains handling for existing removal requests.
- Add and review privacy, terms, and content-removal pages before public launch.
- Redis: `CACHE_DRIVER=redis` / `SESSION_DRIVER=redis`, with automatic fallback to files if Redis is unreachable; `Cache::flush()` replaced seven copies of file-deletion code.
- `bin/cron.php`: expired tokens, old login attempts, expired cache rows, IP data older than 90/180/30 days anonymised, old archived messages, stale cache files, log rotation, heartbeat. Idempotent.
- Admin dashboard **System checks** (Super Administrator only): debug mode, `APP_KEY`, HTTPS, cookie flags, writable folders, GD/fileinfo, SMTP/TMDB/cache status, cron heartbeat, and legacy seeded-admin detection.
- Accessibility: calculated contrast; buttons and accent text recoloured to pass AA; heading hierarchy fixed; scripted lint (`tests/support/htmlcheck.py`).
- Performance: search rewritten (FULLTEXT only for real words, indexed prefix `LIKE` for short input); title indexes; measured throughput and query counts recorded in `docs/DEPLOYMENT.md` §6.
- Deployment verification on Apache (three layouts) and nginx + PHP-FPM using a least-privilege database user; fixed: CSRF failure now returns 403 (Apache turns 419 into 500), uploads `.htaccess` is safe on CGI/FPM hosts and case-insensitive, root `.htaccess` is sub-folder safe and blocks `bin/` and dotfiles.
- Minified assets are built with `bin/build-assets.sh` and used when `APP_ENV=production`. Rebuild them after editing CSS or JS.
- Not built, by design or time: ratings/review UI (tables exist), lazy session start for CDN HTML caching, object-storage uploader, read-replica support, a queue worker, light theme.

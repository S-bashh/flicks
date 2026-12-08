# FLICKS: architecture

## 1. What it is

A server-rendered PHP 8 application (MVC, no framework) on MySQL/MariaDB. It stores **metadata and external links only**; it never hosts video files. Public visitors browse and search; registered users keep a watchlist; staff manage content through a role-based admin area. About 5,000 lines of PHP in 75 classes, 53 view files, 34 tables, 90 routes.

## 2. Request lifecycle

```
browser ─► web server ─► public/index.php  (autoloader, .env, config, error handling, security headers, session)
                              │
                              ▼
                     Router  (method + pattern → controller action; middleware list per route)
                              │   Middleware: CsrfMiddleware, RequireAuth, RequirePermission("content.manage")
                              ▼
                     Controller  (thin: read input, call a service/repository, choose a view)
                        │                 │
                        ▼                 ▼
                 Service (rules)     Repository (SQL only, PDO prepared statements)
                        │                 │
                        └──► Cache ◄──────┘   file or Redis
                              ▼
                     View (plain PHP templates in resources/views, output escaped with e())
```

## 3. Folder structure

```
app/Core/          Autoloader, Env, Config, Router, Request, View, Database, Session, Csrf, Auth, Cache, helpers.php
app/Controllers/   public controllers; Admin/ for the administration area
app/Middleware/    CsrfMiddleware, RequireAuth, RequirePermission
app/Services/      business rules: AuthService, TitleAdminService, UserAdminService, LinkAdminService, ImageUploader,
                   Mailer (SMTP), PublicFormService, FormGuard, HealthCheck, UrlValidator, SearchQuery, Slugger, Tmdb/*
app/Repositories/  one class per aggregate; the only layer that writes SQL
config/app.php     reads environment variables (never secrets in code)
database/          cinemora.sql (schema + seed), migrations/ (empty: schema v1), seeds/
public/            the ONLY web-visible folder: index.php, .htaccess, assets/, uploads/
resources/views/   layouts/, components/, pages/, admin/
routes/web.php     all routes
storage/           cache/ and logs/ (writable, never served)
bin/               cron.php (maintenance), build-assets.sh
tests/             run.php (unit), smoke.sh (post-deploy), support/ (mock TMDB, HTML lint)
docs/              this documentation, deploy/ (nginx, Apache, cron, php.ini samples)
```

Rules the code follows: controllers do not contain SQL; only repositories touch the database; every query uses prepared statements, and the few identifiers that vary (table/column names) come from fixed in-code maps, never from input; views escape all output; configuration comes from the environment.

## 4. Roles and permissions

Three seeded roles and eight permissions (`database/cinemora.sql`). A user can hold several roles; the Super Administrator implicitly holds everything.

| Permission | Super Admin | Administrator | Content Manager |
|---|:-:|:-:|:-:|
| `content.manage` (movies, shows, seasons, episodes, genres) | ✓ | ✓ | ✓ |
| `links.manage` (download sources) | ✓ | ✓ | ✓ |
| `metadata.import` (TMDB) | ✓ | ✓ | ✓ |
| `inbox.manage` (contact messages, removal requests) | ✓ | ✓ | ✓ |
| `users.manage` (suspend, activate, delete, force password change) | ✓ | ✓ | |
| `settings.manage` (settings, homepage, featured) | ✓ | ✓ | |
| `logs.view` | ✓ | ✓ | |
| `roles.assign` | ✓ | | |

Checks happen on the server for every route (`RequirePermission`); menu items are only a convenience. Non-staff get a 404 for `/admin` (the area is not advertised); staff lacking a permission get a 403. Escalation guards live in `UserAdminService`: nobody can act on their own account; only a Super Administrator can change administrator accounts or grant/remove administrator roles; the last active Super Administrator cannot be suspended, demoted or deleted.

## 5. Security model

| Threat | Controls | Where |
|---|---|---|
| SQL injection | PDO prepared statements everywhere, emulation off; fixed identifier maps; search input reduced to safe tokens | `Database`, repositories, `SearchQuery` |
| XSS | Output escaped with `e()`; strict CSP (`script-src 'self'`); JSON-LD encoded with `JSON_HEX_TAG`; hostile TMDB/admin text verified inert | views, `index.php`, `TmdbMapper` |
| CSRF | Per-session token on every POST route (middleware); `SameSite=Lax` cookie | `CsrfMiddleware`, `Csrf` |
| Session hijack / fixation | `HttpOnly`, `SameSite`, `Secure` (when HTTPS), strict mode, ID regenerated at login and password change, bound to the browser's User-Agent hash; the user row is re-read on every request so suspension is immediate | `Session`, `Auth` |
| Brute force | 5 failed logins per account and 20 per IP per 15 min (DB-backed); equal timing for unknown accounts; reset requests limited | `AuthService` |
| Passwords | Argon2id (bcrypt fallback), rehash on login, length/character/common-password/username rules; no shared default admin account | `AuthService`, `Auth` |
| Authentication bypass / privilege escalation | Server-side permission checks per route, escalation guards, forced-password-change gate for flagged accounts | `RequirePermission`, `UserAdminService` |
| Insecure uploads | MIME sniffed with `finfo`, dimensions limited, re-encoded with GD (strips payloads), random file names, strict delete pattern, PHP execution disabled in `uploads/` (Apache and nginx) | `ImageUploader`, `.htaccess`, nginx conf |
| Directory traversal | Only fixed paths are read/deleted; slug and id parameters are validated by pattern | repositories, `ImageUploader` |
| Open redirects / malicious links | Visitors reference internal link ids only; destination is read from the DB, re-validated (http/https only, no credentials), shown on a confirmation page, then reached by CSRF-protected POST (303). Admin URLs reject local/private addresses and may be limited to an allow-list of domains | `DownloadController`, `UrlValidator` |
| Information disclosure | Production errors are generic and logged; `.env`, `app/`, `storage/` etc. blocked by layout/`.htaccess`/nginx; secrets only in `.env` | `index.php`, deploy configs |
| Spam on public forms | Honeypot, minimum fill time, per-IP hourly limits (IP stored only as a keyed hash), CSRF | `FormGuard`, `PublicFormService` |
| Abuse of the TMDB integration | Fixed read-only endpoint set, per-admin request budget, key never leaves the server | `TmdbClient` |
| Secrets in code | `.env` (ignored by git), `.env.example` without secrets; key found in no response, log, cache row or source file in testing | `config/app.php` |

Also: security headers (CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS in production over HTTPS); minimal personal data with documented retention enforced by `bin/cron.php`.

Not covered by an independent audit. Treat the table as the design intent and the evidence in `docs/TESTING.md` as what was actually exercised.

## 6. Database (34 tables)

| Group | Tables |
|---|---|
| Identity & access | `users`, `roles`, `permissions`, `role_permissions`, `user_roles`, `password_resets`, `email_verifications`, `login_attempts` |
| Catalogue | `movies`, `tv_shows`, `seasons`, `episodes`, `genres`, `movie_genres`, `tv_show_genres`, `people`, `movie_cast`, `tv_show_cast` |
| Download sources | `movie_download_links`, `episode_download_links`, `download_clicks` |
| Users' content | `watchlists`, `watchlist_items`, `ratings`, `reviews`, `recently_viewed`, `search_history` |
| Presentation & settings | `featured_content`, `homepage_sections`, `website_settings` |
| Operations | `activity_logs`, `metadata_cache` (also rate-limit counters), `contact_messages`, `removal_requests` |

Integrity and performance: InnoDB, `utf8mb4`, foreign keys with deliberate cascade/SET NULL rules (deleting a show removes its seasons, episodes and links; deleting a user keeps log entries without the link), unique constraints (slugs, TMDB ids, season/episode numbers), composite indexes for the catalogue queries (`status` + date/popularity/rating), FULLTEXT on titles, btree on titles for prefix search. `ratings` and `reviews` exist in the schema but have no user interface yet.

## 7. Caching, performance and background work

- **Cache** (`App\Core\Cache`): file or Redis; `Cache::flush()` after every admin change (Redis: O(1) version bump). Home rows, genre list, filter facets, settings, sitemaps and TMDB responses are cached.
- **Queries:** repositories select only needed columns; lists are paginated; related data is loaded with `IN (…)` batches (no per-row queries). Measured: 2–7 queries per page regardless of catalogue size.
- **Frontend:** no framework (≈100 lines of JavaScript), lazy-loaded images, CSS skeleton loading for live search, responsive grids, minified assets in production with version query strings, gzip and long cache lifetimes, `aspect-ratio` boxes to avoid layout shift.
- **Background jobs:** `bin/cron.php` (token and IP-data cleanup, cache and log housekeeping, heartbeat for the System checks panel).

## 8. Interface and design system

Dark cinematic palette from the brief (`#090B10`, `#11141C`, `#171B25`, text `#F5F5F7` / `#9299A8`, accent `#8B5CF6`), expressed as CSS variables. Contrast was calculated: the brand purple fails WCAG AA for white text (4.23:1) and for text on cards (4.07:1), so buttons use `#7C4DEB` (5.1:1) and accent-coloured text uses `#A78BFA` (6.3:1); the brand purple is kept for borders and chart bars. Mobile has its own bottom tab bar and full-width controls; every interactive target is at least 44 px; focus rings are visible; a skip link and landmarks are present. No light theme was built (the brief allowed a single consistent strategy).

## 9. Extension points

| To add… | Change |
|---|---|
| A second metadata provider | New client next to `Tmdb/TmdbClient` + a mapper; reuse the review form and `TitleAdminService`. |
| Object storage for images | `ImageUploader::store/deleteLocal` and `image_url()`. |
| Read replica | `Database::pdo()`: route SELECTs from repositories. |
| New permission | Row in `permissions`/`role_permissions`, then `RequirePermission::class . ':name'` on the route. |
| New admin page | Controller in `app/Controllers/Admin`, view in `resources/views/admin`, route with `$perm(...)`, entry in `layouts/admin.php`. |

## 10. Decisions, trade-offs and known limitations

- **No framework / no Composer.** Keeps XAMPP and shared hosting trivial and the code small; the cost is that routing, validation and the SMTP client are bespoke (the SMTP client's STARTTLS/SSL paths are untested against a real provider).
- **Server-side rendering** with progressive enhancement: forms work without JavaScript; JavaScript adds live search, trailer dialog, watchlist toggle and confirmation prompts. **These scripts have not been run in a real browser** (only syntax-checked and exercised through their HTTP endpoints).
- **HTML responses are not CDN-cacheable** yet (a session starts on every request).
- **Reviews and ratings** are in the schema only.
- **IP address behind a proxy:** per-IP limits use `REMOTE_ADDR`; configure the web server to restore the real client IP when behind a CDN or load balancer.
- **Legal pages are templates**, not legal advice.
- **TMDB:** tested against a mock only; terms of use and logo requirements must be checked before launch.

## 11. Technical risks identified at the start, and their status

| Risk | Status |
|---|---|
| Legal exposure from linking to infringing content | Mitigated by design: no hosting, no sample links, admin attestation, allow-list option, click wording, removal workflow and inbox. The operator remains responsible for what is linked. |
| "Millions of users" on shared hosting | Not claimed. See `docs/DEPLOYMENT.md` §6. |
| Open redirect / SSRF via links | Closed: ids only, validation at write and read, confirmation page. The server never fetches admin-supplied URLs. |
| Upload attacks | Closed as above. |
| Dependence on one third-party API | TMDB is optional; manual entry always works. |
| Shared-host variability (`.htaccess`, `php_flag`, document root) | Tested three layouts; PHP directives are conditional so CGI/FPM hosts do not return 500. |

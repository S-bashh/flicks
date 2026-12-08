# FLICKS: testing

## 1. Automated tools in the repository

| Tool | What it does | How to run |
|---|---|---|
| `tests/run.php` | 163 dependency-free unit checks: escaping, CSRF tokens, deployment configuration and mail fallback, URL validation (incl. SSRF-style and look-alike domains), search-clause building and injection safety, password and username rules, slugs, upload-path safety, trailer parsing, dates, cast parsing, TMDB mapping and endpoint validation, form guard, settings validation, `site_url()` | `php tests/run.php` (exit code 1 on failure; no database needed) |
| `tests/smoke.sh` | 43 post-deployment checks: public pages, 404s, access control, CSRF rejection, security headers, private files unreachable, uploads protected, sitemap/robots/canonical | `tests/smoke.sh https://your-site` |
| `tests/support/htmlcheck.py` | Accessibility/SEO lint of saved HTML: `lang`, title, description, one `h1`, heading order, `main`, image `alt`, form labels, duplicate ids | `python3 tests/support/htmlcheck.py page.html …` |
| `tests/support/mock_tmdb.py` | Fake TMDB API (fictional titles; 401, 404, 429 with `Retry-After`, 500, garbage JSON, timeout, request counters) | `python3 tests/support/mock_tmdb.py 8098` and set `TMDB_API_KEY=TESTKEY`, `TMDB_BASE_URL=http://127.0.0.1:8098/3` |
| `bin/cron.php` | Maintenance job (also a test target: it is idempotent) | `php bin/cron.php` |

## 2. What was actually exercised during development

Each row was run against a real database and web server, not just read. "Live" means HTTP requests to the running site with cookie sessions.

| Area | Environment | Result |
|---|---|---|
| Schema import, fresh install | MariaDB 10.11 (previous schema version) | Import was verified previously; current removal of the shared administrator seed has not been re-imported against MariaDB |
| Public catalogue, filters, pagination bounds, genre pages, search (incl. injection and XSS probes), detail pages, JSON-LD | Live | Pass. 2–7 queries per page with 2,000 movies / 500 shows |
| Outbound links: confirmation page, CSRF POST, 303, click counting, hidden when disabled or invalid | Live | Pass |
| Registration, login, throttling (6th attempt blocked), session regeneration, password reset (single-use), email verification via SMTP | Live + fake SMTP server | Pass. Plain SMTP only |
| Watchlist, recently viewed, search history, settings, account deletion cascade | Live | Pass |
| Admin RBAC: anonymous → login, non-staff → 404, staff without permission → 403, on pages and POSTs | Live, 5 roles | Pass |
| Movie / TV / season / episode CRUD, slugs, genres, cast, trailers, cascades | Live | Pass |
| Uploads: PNG with appended PHP payload (re-encoded clean), fake image, oversize, `.php` names | Live | Pass; also on Apache and nginx |
| Download links: scheme/credential/private-IP/local rejection, allow-list (look-alike and suffix tricks), attestation | Live | Pass |
| User management escalation guards, immediate effect of suspension and demotion | Live | Pass |
| Settings, homepage sections, featured hero fallbacks, activity log filters | Live | Pass |
| TMDB import (search, cache, 401/404/429/500/garbage/timeout, review-before-save, duplicates, tampering, hostile data, TV seasons, partial failure, idempotent re-import, request budget) | Live against the mock; cURL and PHP-stream transports | Pass. **Not tested against the real TMDB** |
| Sitemap index and parts, robots, canonical, structured data validity | Live | Pass (found and fixed two bugs) |
| Contact form and admin inbox handling for existing removal requests | Live | Pass |
| Redis cache and sessions, flush, fallback when Redis stops | Live with redis-server 7 | Pass |
| Cron maintenance and its idempotency | Live | Pass |
| Production mode (minified assets, HSTS, https canonicals) | Live | Pass |
| Three Apache layouts: `public/` root, project root, XAMPP style; least-privilege DB user (SELECT/INSERT/UPDATE/DELETE only) | Apache 2.4.58 + mod_php 8.3 | Pass, 43/43 smoke checks each; found and fixed a 419→500 problem |
| nginx + PHP-FPM using `docs/deploy/nginx.conf` | nginx 1.24 + PHP-FPM 8.3 | Pass, 43/43 smoke checks |
| Accessibility lint across 40 public, account and admin pages | `htmlcheck.py` | Pass after fixing a heading-level jump |
| Colour contrast of the palette | calculation (WCAG 2.x) | Failures found and fixed (buttons, accent text) |
| Throughput | `ab`, one small VM | Indicative numbers in `docs/DEPLOYMENT.md` §6 |

Bugs found by this testing and fixed: PHP interpolation swallowing a variable in an error message; slug rewritten when a blank slug field was submitted on edit; TV sitemap returning 500; missing home canonical; dashboard dead links; heading-level jump on catalogue pages; contrast failures; Apache turning HTTP 419 into 500; `php_flag` in `.htaccess` would 500 on CGI/FPM hosts; root `.htaccess` loop risk in sub-folder installs; slow search query.

## 3. What has NOT been verified

Be honest with yourself about these before launch:

- **Real browsers and devices.** No page was opened in Chrome, Safari, Firefox, or on a phone. Layout, responsiveness, hover/focus appearance, the mobile tab bar, the live-search dropdown, the trailer dialog, the AJAX watchlist button and `confirm()` prompts were checked by HTML/CSS review and HTTP-level tests only.
- **Assistive technology.** No screen-reader or keyboard-only walkthrough was done; only the automated lint and contrast calculation.
- **Real TMDB**, real SMTP providers (STARTTLS/SSL), real mail deliverability.
- **InfinityFree hosting**, the current fresh schema import on MariaDB, or the production configuration guard running against a live production account. The guard's local/public/configuration cases are covered by unit checks.
- **MySQL 8** (tested on MariaDB 10.11), **PHP 8.2** (tested on 8.3), **Windows XAMPP** specifically (tested on Linux).
- **Load and soak testing**, multi-server operation, CDN behaviour.
- **Independent security review / penetration test.**
- Privacy, terms, and content-removal pages are currently unpublished; add and review them before public launch.

## 4. Manual test checklist

Run through this on a staging copy before launch. Tick each on **desktop, an Android phone and an iPhone** where relevant.

### Install
- [ ] Import `database/cinemora.sql`; site loads with sample content and no download links.
- [ ] Register your own account and promote it to Super Administrator using the SQL in `docs/INSTALL.md`.
- [ ] Admin dashboard *System checks* shows no warnings after hardening.

### Public site
- [ ] Home: hero, rows scroll horizontally by touch, genre chips, no horizontal page scroll at 320 px width.
- [ ] Movies / TV: catalogue cards, pagination, and empty-state rendering.
- [ ] Detail pages: backdrop/poster/metadata; trailer opens in the dialog, closes with Esc and the × button and stops playing; season tabs and episodes.
- [ ] Download sources: *Get link* shows the destination page; *Continue* opens the external site; *Back* does not count a click; disabled links disappear.
- [ ] Search: suggestions appear while typing, Esc closes them, arrow keys move through them; results page separates movies and shows; no-results state.
- [ ] Genre pages; 404 page; `/sitemap.xml`, `/robots.txt`.

### Accounts
- [ ] Register (password rules shown), sign in, sign out, wrong-password message, lock-out after 5 failures.
- [ ] Forgot/reset password (check the local development mail log or production inbox); link works once; expires.
- [ ] Watchlist button toggles without reload; dashboard lists saved items; recently viewed; clear search history.
- [ ] Change email/password; delete account (requires password and typing DELETE).

### Administration (test as Super Administrator, Administrator, Content Manager)
- [ ] Each role sees only its menu items and gets 403/404 on the others by URL.
- [ ] Add/edit/delete a movie with poster upload; replace and remove images; unpublish hides it everywhere (including the sitemap).
- [ ] Add a TV show, season, and episode; delete the show and confirm its images are removed.
- [ ] Try invalid download URLs (`javascript:`, `ftp:`, `http://localhost`, a URL with a password); all are rejected.
- [ ] Users: suspend (user is signed out on their next click), activate, force password change, change roles, delete; try to act on yourself and on a higher role (blocked).
- [ ] Settings and homepage changes appear on the public site immediately.
- [ ] TMDB import (with a real key): search, confirm imported titles are published, import seasons, and verify re-import skips duplicates.
- [ ] Contact form: submit a message, find it in *Inbox*, change its status, and check the email.
- [ ] Existing removal requests: review them in *Inbox* and update their status.

### Quality and security spot-checks
- [ ] Keyboard only: tab through home, a detail page, the login form and an admin form; focus is always visible; no keyboard traps; dialogs return focus.
- [ ] Zoom to 200% and 400%: content reflows.
- [ ] View source of any page: no secrets, no stack traces; `curl -I` shows the security headers.
- [ ] Throttle the network (Slow 3G): pages remain usable; images lazy-load.
- [ ] Run `tests/smoke.sh` against the live URL; run `php tests/run.php` after any code change.

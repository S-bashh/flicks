# FLICKS: deployment guide

Three deployment layouts were tested on real servers (Apache 2.4.58 + mod_php 8.3, and nginx 1.24 + PHP-FPM 8.3, with MariaDB 10.11): see the table in `docs/TESTING.md`. Sample configuration files are in `docs/deploy/`.

## 1. Pick a layout

| Layout | When | URL → files |
|---|---|---|
| **A. Document root = `public/`** (recommended) | VPS, or hosts that let you choose the document root | `https://example.com/` → `cinemora/public/`. Nothing else is reachable. |
| **B. Document root = project folder** | Shared hosting where the root cannot be changed | The root `.htaccess` routes everything into `public/` and refuses `app/`, `config/`, `storage/`, `bin/`, `.env` … `APP_URL` = the site URL (may include a sub-folder, e.g. `https://example.com/cinemora`). |
| **C. XAMPP style** | Local development | `http://localhost/cinemora/public/`, `APP_URL` includes `/cinemora/public`. |

Always set `APP_URL` to the exact public address (scheme, host and any sub-folder, no trailing slash): it drives asset links, canonical URLs, the sitemap and redirects.

## 2. Production checklist

1. `APP_ENV=production`, `APP_DEBUG=false` (hides stack traces, enables minified assets and HSTS).
2. `APP_URL=https://…` and a valid TLS certificate (Let's Encrypt). Set `SESSION_SECURE=true`.
3. `APP_KEY` = a long random string, e.g. `php -r "echo bin2hex(random_bytes(32));"` (it keys the hashes of visitor IP addresses).
4. **Database user with least privilege.** Import the schema with an administrative account, then run the site with a user that cannot change the structure:
   ```sql
   CREATE USER 'cinemora_app'@'localhost' IDENTIFIED BY '<long random password>';
   GRANT SELECT, INSERT, UPDATE, DELETE ON cinemora.* TO 'cinemora_app'@'localhost';
   ```
   This exact privilege set was tested with the whole application, including uploads, imports and the admin area.
5. **Create your administrator.** Register your own account and promote it using the SQL in `docs/INSTALL.md`. Remove any legacy seeded development admin from an existing database. Check the dashboard's **System checks** panel.
6. Permissions: files readable by the web user; **writable only** `storage/cache`, `storage/logs`, `public/uploads`. Keep `.env` unreadable by others (`chmod 640`, group = web user).
7. Schedule the maintenance job (`docs/deploy/crontab.example`): `0 * * * * php /path/to/cinemora/bin/cron.php`.
8. **Optional email:** configure `SMTP_*` and test *Forgot password*. Without SMTP, password reset and email notifications are unavailable; new accounts are activated without email verification.
9. Minified assets: run `./bin/build-assets.sh` after editing `public/assets/css/app.css` or `js/app.js`, and commit the result.
10. Add reviewed privacy, terms, and content-removal pages before public launch; set the contact email in *Settings*.
11. After deploying, run `tests/smoke.sh https://your-site`. It confirms that pages work, security headers are present and private files are not reachable.
12. Backups: nightly `mysqldump --single-transaction cinemora` and a copy of `public/uploads/` (and `.env`). Test a restore.

## 3. Shared hosting notes

- Choose PHP 8.2+ in the control panel and enable `pdo_mysql`, `gd`, `fileinfo` (and `curl`, `mbstring` if offered).
- Upload with FTP/SFTP or the file manager; create the database in the panel and import `database/cinemora.sql` via phpMyAdmin. If your panel forces a prefixed database name (`user_cinemora`), remove the first two lines (`CREATE DATABASE …; USE …;`) before importing into that database and set `DB_NAME` accordingly.
- `.htaccess` is used for routing, headers, compression and caching. It needs `AllowOverride` to allow at least `FileInfo`, `Options` and `Indexes` (the default on most panels). The uploads `.htaccess` is safe on mod_php, CGI and PHP-FPM hosts (the PHP directives are conditional).
- If you can choose the document root, choose `public/` (layout A) and keep everything else outside the web-accessible area.
- Use the host's cron screen for `bin/cron.php`. Without it, the site works, but expired tokens and old IP data are not cleaned up (the System checks panel warns).
- Do not upload `.env.example` in place of `.env`; keep the real `.env` at the project root and ensure it is not publicly downloadable.
- Shared hosting is fine for a launch; see section 6 for what it cannot do.

## 3a. InfinityFree setup

InfinityFree deployments commonly serve files from an account `htdocs` directory. When that is your document root, use layout B: upload the project so `htdocs/public/index.php` and the project-root `.htaccess` are both in place. Do not upload only the `public/` directory.

1. In the InfinityFree control panel, create a MySQL database and note the exact database host, name, username, and password it provides. Import `database/cinemora.sql` using phpMyAdmin; if the host requires a prefixed database, remove the SQL file's initial `CREATE DATABASE` and `USE` lines first.
2. Set the account's PHP version to 8.2 or newer if offered. Verify `pdo_mysql`, `gd`, and `fileinfo` are enabled; the production configuration intentionally refuses to start without them.
3. Configure HTTPS for the domain in the hosting panel and confirm the certificate works before launch. Create `.env` in the project root with `APP_ENV=production`, `APP_DEBUG=false`, the exact HTTPS `APP_URL`, `SESSION_SECURE=true`, database values from the panel, and an `APP_KEY` generated with `php -r "echo bin2hex(random_bytes(32));"`. Never put production values in `.env.example`.
4. SMTP is optional. Without it, new accounts are activated without email verification, password reset is unavailable, and email notifications are not sent. Production never writes reset links or message bodies into logs.
5. Before opening the site to visitors, create an account, verify its email, promote it with the SQL in `docs/INSTALL.md`, sign in to confirm the Admin link, and close public registration if you do not want new accounts. Registration is not currently rate-limited per IP; use provider-side rate limiting if you keep it open and the service offers that feature.
6. Confirm the system checks are clear, then run `tests/smoke.sh https://your-domain` from a machine that has Bash and `curl`. Do not assume shell access or scheduled jobs are available in the free hosting plan. If no cron facility is offered, the site runs but expired tokens and old IP data will remain until maintenance can be run manually.

InfinityFree hosting behavior and enabled PHP extensions depend on the account and control panel; this repository has not been deployed to or tested on an InfinityFree account. Verify each step in the live panel and keep backups of the database, uploads, and `.env`.

The Google OAuth client secret was present in an earlier application configuration. Treat it as exposed: rotate/revoke it in Google Cloud before enabling Google sign-in, then configure the replacement only in the server's `.env`.

## 4. VPS (Ubuntu 24.04 example)

```bash
apt install nginx php8.3-fpm php8.3-{mysql,gd,curl,mbstring,xml,redis} mariadb-server redis-server certbot python3-certbot-nginx
# deploy the code to /var/www/cinemora (git pull / rsync), then:
chown -R www-data:www-data storage public/uploads
cp docs/deploy/nginx.conf /etc/nginx/conf.d/cinemora.conf     # edit server_name, root, fastcgi_pass
cp docs/deploy/php-production.ini /etc/php/8.3/fpm/conf.d/99-cinemora.ini
nginx -t && systemctl reload nginx php8.3-fpm
certbot --nginx -d example.com -d www.example.com
crontab -u www-data docs/deploy/crontab.example
```
The nginx file only lets `index.php` execute, blocks dotfiles, forbids PHP in `uploads/`, sets long cache lifetimes on static files and limits request bodies to 8 MB. An Apache virtual host is in `docs/deploy/apache-vhost.conf`.

**Deploying updates:** upload the new code, keep `.env`, `storage/` and `public/uploads/` untouched, reload PHP-FPM (the production `php.ini` disables opcache timestamp checks), run `tests/smoke.sh`. Schema changes are shipped as SQL files in `database/migrations/`; apply any new migration to existing installations.

## 5. What changes when moving from shared hosting to a VPS

| Area | Shared hosting | VPS | In FLICKS |
|---|---|---|---|
| Document root | Often the account root | You choose: `public/` | Layout A removes the need for the root `.htaccess`. No code changes. |
| Web server / PHP | Apache + shared PHP | nginx or Apache + PHP-FPM, your own `php.ini` and opcache | Use `docs/deploy/*`. |
| Database | Shared MySQL, remote limits | Local or managed MySQL, tuned (`innodb_buffer_pool_size`), replicas possible | Change `DB_HOST/USER/PASS` only. All access goes through `App\Core\Database`, the single place to add a read replica. |
| Cache | Files in `storage/cache` | Redis | `CACHE_DRIVER=redis` (implemented and tested, with automatic file fallback). |
| Sessions | PHP file sessions | Redis, so several servers can share them | `SESSION_DRIVER=redis` (implemented and tested, falls back to files if Redis is down). |
| Background work | Host cron, if any | cron/systemd timers, a queue worker (Supervisor) | `bin/cron.php` is the only job today. The TMDB season import runs inside the web request; move it to a worker if series become very large. |
| Uploaded images | `public/uploads` on local disk | Shared disk or object storage (S3, R2) + CDN | Not implemented. Local disk only. Changes needed: `ImageUploader::store/deleteLocal` and `image_url()`; TMDB images are already served from TMDB's CDN. |
| CDN / TLS | Host-provided TLS | Cloudflare or similar in front, Let's Encrypt on the origin | See section 6. |
| Logs / monitoring | `storage/logs/*.log` (rotated by `cron.php`) | systemd/journald, logrotate, uptime and error monitoring (Sentry, UptimeRobot, Grafana) | The app writes PHP errors to `storage/logs/php-error.log`. No external monitoring is bundled. |
| Backups | Panel backups | `mysqldump` + file sync to off-site storage | Section 2, item 12. |
| Deploys | FTP | git/rsync + reload PHP-FPM + smoke test | Section 4. |

## 6. Scalability: what is and is not claimed

**Measured on one small virtual machine** (Apache + mod_php + opcache, production mode, 2,000 movies and 500 shows in the database; `ab -n 400 -c 8`; indicative only, not a load test):

| Page | Requests/second | Mean / p95 | Database queries |
|---|---|---|---|
| Home (row data cached) | ~1,000 | 8 ms / 11 ms | 0 warm, 15 cold |
| Movie catalogue | ~520 | 15 ms / 25 ms | 2–4 |
| Movie detail | ~290 | 28 ms / 37 ms | 5 |
| Search, typical word | ~530 | 15 ms / 19 ms | 4 |
| Search matching the whole catalogue | ~67 | 119 ms / 158 ms | 4 |

Query counts stay flat as the catalogue grows (no N+1 patterns). **Not done:** load testing with realistic traffic, tests above a few thousand titles, tests with several application servers.

**Design that allows growth.** The PHP tier is stateless once sessions and cache are in Redis, so more application servers can be added behind a load balancer; configuration is environment-based; there are no hard-coded server paths; reads are index-supported and paginated; hot public data is cached with explicit invalidation.

**What will limit you first, and what to do:**
1. *The single database server.* Add read replicas (change `Database`), then tune indexes with real traffic.
2. *HTML is not CDN-cacheable yet.* Every response starts a session cookie, so Cloudflare will not cache HTML by default. Cache static files and `uploads/` now (safe). Caching anonymous HTML needs sessions to be started lazily, which has not been implemented.
3. *Uploads on local disk* block multi-server setups until moved to shared or object storage.
4. *Search* uses MySQL FULLTEXT. Beyond roughly 100,000 titles, move to a search engine (Meilisearch, OpenSearch).
5. *Synchronous TMDB imports* should move to a queue worker for very long series.

"Millions of users" is a direction the architecture allows with infrastructure upgrades; it is **not** a tested capacity. Do not run a high-traffic launch on shared hosting.

## 7. Cloudflare (or any CDN) rules of thumb

- Cache: `/assets/*` and `/uploads/*` (long lifetimes; asset URLs carry a version query string).
- Bypass cache: `/admin*`, `/account*`, `/login`, `/register`, `/forgot-password`, `/reset-password/*`, `/go/*`, `/search*`, `/watchlist/*`, and any request with the `cinemora_sid` cookie.
- Enable "Always use HTTPS", HSTS, and the WAF's rate limiting for `/login`, `/register`, and `/contact` (the app also throttles these itself).
- If the CDN sits in front, make sure PHP sees the real client IP (`CF-Connecting-IP`) before relying on per-IP limits. The app currently uses `REMOTE_ADDR`; configure nginx `real_ip` or Apache `mod_remoteip`.

## 8. Social sign-in

Social sign-in is optional. Configure credentials in the server's `.env`; do not commit provider secrets or private keys.

- Google: create a Web OAuth client and add the exact redirect URI `https://your-domain.example/oauth/google/callback`. Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.
- Apple: configure a Sign in with Apple Services ID, website domain, and return URL `https://your-domain.example/oauth/apple/callback`. Set `APPLE_SERVICE_ID`, `APPLE_TEAM_ID`, `APPLE_KEY_ID`, and `APPLE_PRIVATE_KEY_PATH`. Apple requires a public HTTPS domain; localhost and non-public callback hosts are not enabled. The `.p8` key must be stored outside `public/`.
- Set `APP_URL` to the exact public base URL, including any deployment subfolder. The callback paths above are appended to it.
- For an existing installation, run `database/migrations/001_create_oauth_identities.sql` after the main schema import. Fresh installs already include the identity table.

The app validates provider state, nonce, token signature, issuer, audience, and expiry. It only links an existing account when the provider confirms the same email, and it only creates a social account when public registration is open. Complete provider-console setup and test each callback over the deployed HTTPS domain before launch.

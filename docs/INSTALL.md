# FLICKS: installation guide

## 1. Requirements

| Need | Details |
|---|---|
| PHP | 8.2 or newer. Developed and tested on PHP 8.3 (not run on 8.2). |
| PHP extensions | `pdo_mysql`, `gd`, `fileinfo` (required); `curl`, `mbstring` (recommended); `redis` (optional). |
| Database | MySQL 8 or MariaDB 10.4+ (tested on MariaDB 10.11), InnoDB, `utf8mb4`. |
| Web server | Apache 2.4 with `mod_rewrite` (XAMPP has it). Nginx works too: see `docs/DEPLOYMENT.md`. |
| Optional | SMTP account (email), TMDB API key (metadata import), Redis. |

## 2. Install with XAMPP (Windows, macOS or Linux)

1. **Start** Apache and MySQL in the XAMPP control panel.
2. **Copy the project.** Extract the ZIP so you have `htdocs/cinemora/` (the folder containing `app/`, `public/`, `database/` …).
3. **Create the database and import the data.**
   - Open phpMyAdmin (`http://localhost/phpmyadmin`) → **Import** → choose `database/cinemora.sql` → **Go**. The file creates the `cinemora` database itself (22 KB, well under phpMyAdmin's upload limit).
   - Or on the command line: `mysql -u root < database/cinemora.sql`.
4. **Configure.** Copy `.env.example` to `.env` and edit it:
   ```
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost/cinemora/public
   DB_HOST=127.0.0.1
   DB_NAME=cinemora
   DB_USER=root
   DB_PASS=
   ```
   (XAMPP's default MySQL user is `root` with an empty password. Never do that on a live server; see `docs/DEPLOYMENT.md`.)
5. **Folders must be writable** by Apache: `storage/cache`, `storage/logs`, `public/uploads`. On Windows this is normally already true; on Linux/macOS run `chmod -R u+rwX,g+rwX storage public/uploads` and make sure the group is Apache's.
6. **Open** `http://localhost/cinemora/public/`.

### Sign in to the administration area

The schema intentionally does not seed a shared administrator account. Register your own account, then promote it using phpMyAdmin (replace the example address):

```sql
INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT id, 1 FROM users WHERE email = 'you@example.com';
```

Role `1` is the seeded Super Administrator role. Sign out and back in; the **Admin** link will appear. If registration is closed, enable it for setup, then close it again in *Admin → Settings* if you do not want public registration.

## 3. Optional features

| Feature | How |
|---|---|
| **Email** (verification, password reset, contact notifications) | Fill `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION` (`tls`, `ssl` or `none`), `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM` in `.env`. With no `SMTP_HOST`, local development writes messages to `storage/logs/mail.log` and auto-verifies accounts. Production requires SMTP and never logs message bodies or reset links. |
| **TMDB import** | Put `TMDB_API_KEY` (or `TMDB_READ_TOKEN`) in `.env`, then use **Import (TMDB)** in the admin menu. |
| **Redis** | `CACHE_DRIVER=redis` and/or `SESSION_DRIVER=redis` plus `REDIS_*`. Needs the `redis` PHP extension. If Redis is unreachable the site falls back to files. |
| **Scheduled maintenance** | Run `php bin/cron.php` every hour (Windows Task Scheduler or cron). Optional locally, recommended live. |
| **Minified assets** | `./bin/build-assets.sh` (needs Node.js once). They are used when `APP_ENV=production`. Minified files are already included for the shipped CSS/JS. |

## 4. First steps in the admin

1. *Settings*: set the tagline and contact email.
2. *Genres*: review the 13 seeded genres.
3. *Movies / TV shows*: add titles by hand or import from TMDB. Imported titles are published automatically.
4. Movie and series pages show a disabled **Download** button marked "Coming Soon!".
5. *Homepage*: choose the featured hero and the order of rows.
6. Privacy, terms, and content-removal pages are currently unpublished. Add reviewed versions before deploying the site publicly.

## 5. Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| Blank page or "Something went wrong" | Set `APP_DEBUG=true` temporarily, or read `storage/logs/php-error.log`. |
| Every page except the home page is 404 | `mod_rewrite` is off, or `AllowOverride` is `None`. In XAMPP it is on by default. |
| No CSS / broken layout | `APP_URL` does not match the address in your browser (path included). |
| "could not find driver" | Enable `extension=pdo_mysql` in `php.ini` and restart Apache. |
| Image upload fails | `public/uploads` is not writable, or `gd` / `fileinfo` are disabled (see *System checks*). |
| Cannot sign in as admin after changing the database | Register your account, then promote it with the SQL in *Sign in to the administration area*. |
| Emails never arrive | Configure `SMTP_HOST` and check `storage/logs/php-error.log` for SMTP connection errors; production does not log message contents. |

## 6. Automated checks

```
php tests/run.php                 # 163 unit checks, no database needed
tests/smoke.sh http://localhost/cinemora/public   # deployment smoke test (needs curl + a running site)
python3 tests/support/htmlcheck.py page.html      # accessibility/SEO lint of saved HTML
python3 tests/support/mock_tmdb.py 8098           # fake TMDB API for offline import testing
```

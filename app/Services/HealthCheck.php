<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Cache, Database};
use App\Repositories\MetadataCacheRepository;
use App\Services\Tmdb\TmdbClient;

/** Configuration and environment checks shown to Super Administrators. Each item: [level ok|warn|info, label, hint]. */
final class HealthCheck
{
    /** @return array<int,array{0:string,1:string,2:string}> */
    public static function run(): array
    {
        $prod = config('app.env') === 'production';
        $url = (string) config('app.url');
        $root = dirname(__DIR__, 2);
        $out = [];
        $add = static function (string $level, string $label, string $hint = '') use (&$out): void { $out[] = [$level, $label, $hint]; };

        $add($prod ? 'ok' : 'info', $prod ? 'Production mode' : 'Development mode', $prod ? '' : 'Set APP_ENV=production on the live site (enables minified assets and HSTS).');
        $add(!config('app.debug') ? 'ok' : ($prod ? 'warn' : 'info'), !config('app.debug') ? 'Error details are hidden from visitors' : 'APP_DEBUG is on', 'Set APP_DEBUG=false on a live site so stack traces are never shown.');
        $key = (string) config('app.key');
        $keyOk = strlen($key) >= 64 && stripos($key, 'change-me') === false;
        $add($keyOk ? 'ok' : 'warn', $keyOk ? 'APP_KEY is customised' : 'APP_KEY is missing or too short', 'Set APP_KEY to at least 64 characters of generated random data.');
        $https = str_starts_with($url, 'https://');
        $add($https ? 'ok' : ($prod ? 'warn' : 'info'), $https ? 'APP_URL uses HTTPS' : 'APP_URL is not HTTPS', 'Use https:// in APP_URL for sitemap, canonical links and HSTS.');
        $add(!$https || config('app.session_secure') ? 'ok' : 'warn', !$https || config('app.session_secure') ? 'Session cookie "Secure" flag is consistent' : 'SESSION_SECURE is off while the site uses HTTPS', 'Set SESSION_SECURE=true so the session cookie is only sent over HTTPS.');
        foreach (['storage/cache', 'storage/logs', 'public/uploads'] as $d) {
            $ok = is_dir("$root/$d") && is_writable("$root/$d");
            $add($ok ? 'ok' : 'warn', $ok ? "$d is writable" : "$d is not writable", 'The web server user needs write access to this folder.');
        }
        $add(function_exists('imagecreatefromstring') ? 'ok' : 'warn', function_exists('imagecreatefromstring') ? 'Image processing (GD) is available' : 'PHP GD extension missing', 'Without GD uploads are stored as-is instead of being re-encoded. Enable extension=gd.');
        $add(class_exists(\finfo::class) ? 'ok' : 'warn', class_exists(\finfo::class) ? 'File-type detection (fileinfo) is available' : 'PHP fileinfo extension missing', 'Uploads cannot be validated without it. Enable extension=fileinfo.');
        $add(Mailer::enabled() ? 'ok' : ($prod ? 'warn' : 'info'), Mailer::enabled() ? 'Email (SMTP) is configured' : 'Email is not configured', 'Optional. Without SMTP, email verification, password resets, and email notifications are unavailable; production never writes message contents or reset links to logs.');
        $add(TmdbClient::enabled() ? 'ok' : 'info', TmdbClient::enabled() ? 'TMDB import is configured' : 'TMDB import is not configured', 'Optional. Add TMDB_API_KEY to enable metadata import.');
        $want = (string) config('app.cache.driver');
        $add($want === 'redis' && Cache::driver() !== 'redis' ? 'warn' : 'ok', 'Cache driver: ' . Cache::driver(), $want === 'redis' && Cache::driver() !== 'redis' ? 'CACHE_DRIVER=redis but Redis is unreachable; the site is using the file cache.' : '');
        $cron = MetadataCacheRepository::get('cron:last');
        $age = $cron ? time() - (int) ($cron['at'] ?? 0) : null;
        $add($age !== null && $age < 7200 ? 'ok' : 'warn', $age === null ? 'Maintenance job has never run' : ($age < 7200 ? 'Maintenance job ran ' . max(1, intdiv($age, 60)) . ' min ago' : 'Maintenance job last ran ' . intdiv($age, 3600) . ' h ago'), 'Schedule "php bin/cron.php" hourly (see docs/DEPLOYMENT.md). It cleans expired tokens and old IP data.');
        $default = Database::one("SELECT id FROM users WHERE email = 'admin@cinemora.test'");
        $add($default ? 'warn' : 'ok', $default ? 'A legacy seeded administrator account remains' : 'No legacy seeded administrator account found', 'Remove the old development account from the users table after promoting your own Super Administrator.');
        return $out;
    }
}

#!/usr/bin/env php
<?php
declare(strict_types=1);
/**
 * Scheduled maintenance. Run from the command line only:
 *   php bin/cron.php            (every hour is plenty; cPanel cron or a systemd timer works)
 * It is the "background job" layer for shared hosting. Every task is idempotent and safe to run twice.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
require $root . '/app/Core/Autoloader.php';
require $root . '/app/Core/helpers.php';
App\Core\Autoloader::register($root);
App\Core\Env::load($root . '/.env');
App\Core\Config::load($root . '/config');
date_default_timezone_set('UTC');

use App\Core\Database;

$pdo = Database::pdo();
$now = gmdate('Y-m-d H:i:s');
$run = static function (string $label, string $sql, array $p = []) use ($pdo): void {
    $st = $pdo->prepare($sql);
    $st->execute($p);
    printf("%-52s %d row(s)\n", $label, $st->rowCount());
};

echo '[' . $now . " UTC] FLICKS maintenance\n";
$run('expired / used password-reset tokens', 'DELETE FROM password_resets WHERE expires_at < :t OR used_at IS NOT NULL', ['t' => gmdate('Y-m-d H:i:s', time() - 86400)]);
$run('expired email-confirmation tokens', 'DELETE FROM email_verifications WHERE expires_at < :t', ['t' => gmdate('Y-m-d H:i:s', time() - 86400)]);
$run('login attempts older than 7 days', 'DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 7 DAY)');
$run('expired metadata/rate-limit cache rows', 'DELETE FROM metadata_cache WHERE expires_at < :t', ['t' => $now]);
$run('click IP hashes older than 90 days (anonymised)', 'UPDATE download_clicks SET ip_hash = NULL WHERE ip_hash IS NOT NULL AND clicked_at < (NOW() - INTERVAL 90 DAY)');
$run('activity-log IPs older than 180 days (anonymised)', 'UPDATE activity_logs SET ip_address = NULL WHERE ip_address IS NOT NULL AND created_at < (NOW() - INTERVAL 180 DAY)');
$run('contact-form IP hashes older than 30 days', 'UPDATE contact_messages SET ip_hash = NULL WHERE ip_hash IS NOT NULL AND created_at < (NOW() - INTERVAL 30 DAY)');
$run('removal-request IP hashes older than 30 days', 'UPDATE removal_requests SET ip_hash = NULL WHERE ip_hash IS NOT NULL AND created_at < (NOW() - INTERVAL 30 DAY)');
$run('archived contact messages older than 1 year', "DELETE FROM contact_messages WHERE status = 'archived' AND created_at < (NOW() - INTERVAL 365 DAY)");

// stale file-cache entries (the Redis driver expires keys itself)
$removed = 0;
foreach (glob($root . '/storage/cache/*.cache') ?: [] as $f) {
    if (filemtime($f) < time() - 86400) { @unlink($f); $removed++; }
}
printf("%-52s %d file(s)\n", 'file-cache entries older than 1 day', $removed);

// keep the logs from growing without bound: rotate anything over 5 MB, keep 3 generations
foreach (glob($root . '/storage/logs/*.log') ?: [] as $log) {
    if (filesize($log) > 5 * 1024 * 1024) {
        @unlink("$log.3"); @rename("$log.2", "$log.3"); @rename("$log.1", "$log.2"); @rename($log, "$log.1");
        echo "rotated $log\n";
    }
}
\App\Repositories\MetadataCacheRepository::put('cron:last', ['at' => time()], 86400 * 30);   // read by the admin "System checks" panel
echo "done\n";

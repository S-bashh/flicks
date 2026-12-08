<?php
declare(strict_types=1);
namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('cinemora_sid');
        $appleFormPost = config('app.oauth.apple.service_id', '') !== ''
            && parse_url((string) config('app.url', ''), PHP_URL_SCHEME) === 'https';
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => (bool) config('app.session_secure', false) || $appleFormPost,
            'httponly' => true,
            'samesite' => $appleFormPost ? 'None' : 'Lax',
        ]);
        if (config('app.cache.session_driver') === 'redis' && extension_loaded('redis') && self::redisReachable()) {
            $c = (array) config('app.cache.redis');
            ini_set('session.save_handler', 'redis');
            ini_set('session.save_path', 'tcp://' . $c['host'] . ':' . $c['port'] . ($c['password'] !== '' ? '?auth=' . rawurlencode((string) $c['password']) : ''));
        }
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    /** Redis sessions are only enabled when Redis answers; otherwise PHP's default file sessions keep logins working. */
    private static function redisReachable(): bool
    {
        $c = (array) config('app.cache.redis');
        $r = new \Redis();
        try {
            $ok = @$r->connect((string) $c['host'], (int) $c['port'], 1.0);
            if ($ok && ($c['password'] ?? '') !== '') { $r->auth((string) $c['password']); }
            $r->close();
            return (bool) $ok;
        } catch (\Throwable $e) {
            error_log('session: redis unavailable, using file sessions');
            return false;
        }
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = [$type, $message];
    }

    public static function pullFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $c = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $c['path'], 'secure' => $c['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
    }
}

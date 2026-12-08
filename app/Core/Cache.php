<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Application cache. Drivers: "file" (storage/cache, works on any host) or "redis" (phpredis).
 * flush() invalidates everything: the file driver deletes files, Redis bumps a version number (O(1)).
 * If Redis is selected but unreachable, the cache silently falls back to files so the site stays up.
 */
final class Cache
{
    private static ?\Redis $redis = null;
    private static bool $redisTried = false;

    private static function redis(): ?\Redis
    {
        if (self::$redisTried) {
            return self::$redis;
        }
        self::$redisTried = true;
        if (config('app.cache.driver') !== 'redis' || !extension_loaded('redis')) {
            return null;
        }
        try {
            $c = (array) config('app.cache.redis');
            $r = new \Redis();
            if (!$r->connect((string) $c['host'], (int) $c['port'], 1.5)) { return null; }
            if (($c['password'] ?? '') !== '') { $r->auth((string) $c['password']); }
            $r->select((int) ($c['db'] ?? 0));
            return self::$redis = $r;
        } catch (\Throwable $e) {
            error_log('cache: redis unavailable, using files (' . $e->getMessage() . ')');
            return null;
        }
    }

    private static function version(\Redis $r): string
    {
        $v = $r->get('cinemora:cache:ver');
        return $v === false ? '0' : (string) $v;
    }

    public static function remember(string $key, int $ttl, callable $producer)
    {
        if ($r = self::redis()) {
            $rk = 'cinemora:cache:' . self::version($r) . ':' . hash('sha256', $key);
            $hit = $r->get($rk);
            if ($hit !== false && ($d = @unserialize((string) $hit, ['allowed_classes' => false])) !== false) {
                return $d;
            }
            $value = $producer();
            $r->setex($rk, max(1, $ttl), serialize($value));
            return $value;
        }
        $file = dirname(__DIR__, 2) . '/storage/cache/' . hash('sha256', $key) . '.cache';
        if (is_file($file) && filemtime($file) + $ttl > time()) {
            $data = @unserialize((string) file_get_contents($file), ['allowed_classes' => false]);
            if ($data !== false) {
                return $data;
            }
        }
        $value = $producer();
        @file_put_contents($file, serialize($value), LOCK_EX);
        return $value;
    }

    public static function flush(): void
    {
        if ($r = self::redis()) {
            $r->incr('cinemora:cache:ver');
        }
        foreach (glob(dirname(__DIR__, 2) . '/storage/cache/*.cache') ?: [] as $f) {
            @unlink($f);
        }
    }

    /** True when the Redis driver is selected and reachable (also used to decide whether Redis sessions are safe). */
    public static function redisAvailable(): bool
    {
        return self::redis() !== null;
    }

    public static function driver(): string
    {
        return self::redis() ? 'redis' : 'file';
    }
}

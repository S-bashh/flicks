<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

/** Cache (and counters) in the metadata_cache table. Expiry is evaluated in PHP/UTC. */
final class MetadataCacheRepository
{
    private const MAX_PAYLOAD_BYTES = 524288;

    public static function get(string $key): ?array
    {
        $r = Database::one('SELECT payload FROM metadata_cache WHERE cache_key = :k AND expires_at > :n', ['k' => $key, 'n' => gmdate('Y-m-d H:i:s')]);
        if (!$r) { return null; }
        $d = json_decode($r['payload'], true);
        return is_array($d) ? $d : null;
    }

    public static function put(string $key, array $data, int $ttl): void
    {
        $payload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (strlen($payload) > self::MAX_PAYLOAD_BYTES) {
            Database::pdo()->prepare('DELETE FROM metadata_cache WHERE cache_key = :k')->execute(['k' => $key]);
            return;
        }
        Database::pdo()->prepare('INSERT INTO metadata_cache (cache_key, payload, expires_at) VALUES (:k,:p,:e) ON DUPLICATE KEY UPDATE payload = VALUES(payload), expires_at = VALUES(expires_at)')
            ->execute(['k' => $key, 'p' => $payload, 'e' => gmdate('Y-m-d H:i:s', time() + $ttl)]);
        if (random_int(1, 50) === 1) {
            Database::pdo()->prepare('DELETE FROM metadata_cache WHERE expires_at < :n')->execute(['n' => gmdate('Y-m-d H:i:s')]);
        }
    }

    /** Atomically increments a counter that lives for $ttl seconds and returns the new value. */
    public static function increment(string $key, int $ttl): int
    {
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO metadata_cache (cache_key, payload, expires_at) VALUES (:k, "1", :e) ON DUPLICATE KEY UPDATE payload = CAST(payload AS UNSIGNED) + 1')
            ->execute(['k' => $key, 'e' => gmdate('Y-m-d H:i:s', time() + $ttl)]);
        return (int) Database::one('SELECT payload FROM metadata_cache WHERE cache_key = :k', ['k' => $key])['payload'];
    }
}

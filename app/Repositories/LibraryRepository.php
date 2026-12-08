<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

/** Per-user content: watchlist, recently viewed, search history. */
final class LibraryRepository
{
    private const TYPES = ['movie', 'tv_show'];

    private function listId(int $userId): int
    {
        Database::pdo()->prepare("INSERT IGNORE INTO watchlists (user_id, name) VALUES (:u, 'Watchlist')")->execute(['u' => $userId]);
        return (int) Database::one("SELECT id FROM watchlists WHERE user_id = :u AND name = 'Watchlist'", ['u' => $userId])['id'];
    }

    private function published(string $type, int $id): bool
    {
        $t = $type === 'movie' ? 'movies' : 'tv_shows';
        return (bool) Database::one("SELECT id FROM $t WHERE id = :id AND status = 'published'", ['id' => $id]);
    }

    public function has(int $userId, string $type, int $id): bool
    {
        return (bool) Database::one(
            "SELECT 1 AS x FROM watchlist_items wi JOIN watchlists w ON w.id = wi.watchlist_id
             WHERE w.user_id = :u AND wi.content_type = :t AND wi.content_id = :i",
            ['u' => $userId, 't' => $type, 'i' => $id]
        );
    }

    /** @return bool|null new state (true = now saved), null if the title does not exist */
    public function toggle(int $userId, string $type, int $id): ?bool
    {
        if (!in_array($type, self::TYPES, true) || !$this->published($type, $id)) {
            return null;
        }
        $list = $this->listId($userId);
        if ($this->has($userId, $type, $id)) {
            Database::pdo()->prepare('DELETE FROM watchlist_items WHERE watchlist_id = :w AND content_type = :t AND content_id = :i')->execute(['w' => $list, 't' => $type, 'i' => $id]);
            return false;
        }
        Database::pdo()->prepare('INSERT IGNORE INTO watchlist_items (watchlist_id, content_type, content_id) VALUES (:w,:t,:i)')->execute(['w' => $list, 't' => $type, 'i' => $id]);
        return true;
    }

    public function watchlist(int $userId, ?string $type = null, int $limit = 60): array
    {
        $parts = [];
        $p = ['u' => $userId];
        if ($type === null || $type === 'movie') {
            $parts[] = "SELECT 'movies' AS route, 'movie' AS ctype, m.id, m.slug, m.title, m.release_year, m.rating, m.poster_path, wi.added_at
                FROM watchlist_items wi JOIN watchlists w ON w.id = wi.watchlist_id JOIN movies m ON m.id = wi.content_id AND wi.content_type = 'movie'
                WHERE w.user_id = :u AND m.status = 'published'";
        }
        if ($type === null || $type === 'tv_show') {
            $parts[] = "SELECT 'tv-shows' AS route, 'tv_show' AS ctype, s.id, s.slug, s.title, s.first_air_year AS release_year, s.rating, s.poster_path, wi.added_at
                FROM watchlist_items wi JOIN watchlists w ON w.id = wi.watchlist_id JOIN tv_shows s ON s.id = wi.content_id AND wi.content_type = 'tv_show'
                WHERE w.user_id = :u2 AND s.status = 'published'";
            $p['u2'] = $userId;
        }
        if (count($parts) === 1) { unset($p['u2']); }
        return Database::all(implode(' UNION ALL ', $parts) . ' ORDER BY added_at DESC LIMIT ' . (int) $limit, $p);
    }

    public function counts(int $userId): array
    {
        $r = Database::all(
            "SELECT wi.content_type AS t, COUNT(*) AS n FROM watchlist_items wi JOIN watchlists w ON w.id = wi.watchlist_id WHERE w.user_id = :u GROUP BY wi.content_type",
            ['u' => $userId]
        );
        $out = ['movie' => 0, 'tv_show' => 0];
        foreach ($r as $row) { $out[$row['t']] = (int) $row['n']; }
        return $out;
    }

    public function touchViewed(int $userId, string $type, int $id): void
    {
        Database::pdo()->prepare('INSERT INTO recently_viewed (user_id, content_type, content_id) VALUES (:u,:t,:i) ON DUPLICATE KEY UPDATE viewed_at = CURRENT_TIMESTAMP')
            ->execute(['u' => $userId, 't' => $type, 'i' => $id]);
    }

    public function recent(int $userId, int $limit = 24): array
    {
        return Database::all(
            "SELECT * FROM (
               SELECT 'movies' AS route, m.id, m.slug, m.title, m.release_year, m.rating, m.poster_path, rv.viewed_at
                 FROM recently_viewed rv JOIN movies m ON m.id = rv.content_id AND rv.content_type = 'movie' WHERE rv.user_id = :u AND m.status = 'published'
               UNION ALL
               SELECT 'tv-shows', s.id, s.slug, s.title, s.first_air_year, s.rating, s.poster_path, rv.viewed_at
                 FROM recently_viewed rv JOIN tv_shows s ON s.id = rv.content_id AND rv.content_type = 'tv_show' WHERE rv.user_id = :u2 AND s.status = 'published'
             ) x ORDER BY viewed_at DESC LIMIT " . (int) $limit,
            ['u' => $userId, 'u2' => $userId]
        );
    }

    public function addSearch(int $userId, string $q): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM search_history WHERE user_id = :u AND query = :q')->execute(['u' => $userId, 'q' => $q]);
        $pdo->prepare('INSERT INTO search_history (user_id, query) VALUES (:u,:q)')->execute(['u' => $userId, 'q' => $q]);
        $pdo->prepare('DELETE FROM search_history WHERE user_id = :u AND id NOT IN (SELECT id FROM (SELECT id FROM search_history WHERE user_id = :u2 ORDER BY id DESC LIMIT 20) k)')
            ->execute(['u' => $userId, 'u2' => $userId]);
    }

    public function searches(int $userId, int $limit = 10): array
    {
        return array_column(Database::all('SELECT query FROM search_history WHERE user_id = :u ORDER BY id DESC LIMIT ' . (int) $limit, ['u' => $userId]), 'query');
    }

    public function clearSearches(int $userId): void
    {
        Database::pdo()->prepare('DELETE FROM search_history WHERE user_id = :u')->execute(['u' => $userId]);
    }
}

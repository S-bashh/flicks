<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class AdminStatsRepository
{
    public function totals(): array
    {
        $one = static fn (string $sql) => (int) (Database::one($sql)['n'] ?? 0);
        return [
            'movies'   => $one('SELECT COUNT(*) AS n FROM movies'),
            'shows'    => $one('SELECT COUNT(*) AS n FROM tv_shows'),
            'episodes' => $one('SELECT COUNT(*) AS n FROM episodes'),
            'users'    => $one('SELECT COUNT(*) AS n FROM users'),
            'clicks'   => $one('SELECT COUNT(*) AS n FROM download_clicks'),
            'links'    => $one('SELECT (SELECT COUNT(*) FROM movie_download_links) + (SELECT COUNT(*) FROM episode_download_links) AS n'),
        ];
    }

    /** @return array<string,int> last $days days, oldest first, zero-filled */
    public function clicksPerDay(int $days = 14): array
    {
        $rows = Database::all('SELECT DATE(clicked_at) AS d, COUNT(*) AS n FROM download_clicks WHERE clicked_at >= (CURDATE() - INTERVAL ' . (int) ($days - 1) . ' DAY) GROUP BY d');
        $map = array_column($rows, 'n', 'd');
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i day"));
            $out[$d] = (int) ($map[$d] ?? 0);
        }
        return $out;
    }

    public function recentContent(int $limit = 8): array
    {
        return Database::all(
            "SELECT * FROM (
               SELECT 'movie' AS kind, id, title, status, created_at FROM movies
               UNION ALL SELECT 'tv_show', id, title, status, created_at FROM tv_shows
             ) x ORDER BY created_at DESC, id DESC LIMIT " . (int) $limit
        );
    }

    public function recentActivity(int $limit = 10): array
    {
        return Database::all(
            'SELECT a.action, a.entity_type, a.entity_id, a.created_at, u.username FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT ' . (int) $limit
        );
    }
}

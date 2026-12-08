<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;
use App\Services\UrlValidator;

final class DownloadRepository
{
    private const TABLES = ['movie' => 'movie_download_links', 'episode' => 'episode_download_links'];

    public function find(string $type, int $id): ?array
    {
        $t = self::TABLES[$type] ?? null;
        return $t ? Database::one("SELECT id, url, source_name, resolution FROM $t WHERE id = :id AND is_active = 1", ['id' => $id]) : null;
    }

    /** Public listing never includes the destination URL; visitors only ever see internal IDs. */
    public function forMovie(int $movieId): array
    {
        return $this->publicRows(Database::all(
            'SELECT id, url, resolution, file_size, file_format, source_name FROM movie_download_links
             WHERE movie_id = :id AND is_active = 1 ORDER BY CAST(resolution AS UNSIGNED), id',
            ['id' => $movieId]
        ));
    }

    public function forEpisodes(array $episodeIds): array
    {
        if (!$episodeIds) {
            return [];
        }
        $in = implode(',', array_fill(0, count($episodeIds), '?'));
        $out = [];
        foreach ($this->publicRows(Database::all(
            "SELECT id, url, episode_id, resolution, file_size, file_format, source_name FROM episode_download_links
             WHERE episode_id IN ($in) AND is_active = 1 ORDER BY CAST(resolution AS UNSIGNED), id",
            array_values($episodeIds)
        )) as $row) {
            $out[$row['episode_id']][] = $row;
        }
        return $out;
    }

    /** Drops rows whose stored URL fails validation and strips the URL so it never reaches a public page. */
    private function publicRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            if (UrlValidator::safeExternal($r['url']) !== null) {
                unset($r['url']);
                $out[] = $r;
            }
        }
        return $out;
    }

    public function recordClick(string $type, int $id, ?int $userId, string $ipHash): void
    {
        $t = self::TABLES[$type];
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE $t SET click_count = click_count + 1 WHERE id = :id")->execute(['id' => $id]);
            $pdo->prepare('INSERT INTO download_clicks (link_type, link_id, user_id, ip_hash) VALUES (:t, :i, :u, :h)')
                ->execute(['t' => $type, 'i' => $id, 'u' => $userId, 'h' => $ipHash]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

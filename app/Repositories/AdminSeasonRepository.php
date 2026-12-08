<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class AdminSeasonRepository
{
    public function seasons(int $showId): array
    {
        return Database::all(
            'SELECT s.*, (SELECT COUNT(*) FROM episodes e WHERE e.season_id = s.id) AS episode_count FROM seasons s WHERE s.tv_show_id = :id ORDER BY s.season_number',
            ['id' => $showId]
        );
    }

    public function season(int $id): ?array
    {
        return Database::one('SELECT * FROM seasons WHERE id = :id', ['id' => $id]);
    }

    public function seasonNumberTaken(int $showId, int $n, ?int $exceptId): bool
    {
        return (bool) Database::one('SELECT id FROM seasons WHERE tv_show_id = :s AND season_number = :n AND id <> :x', ['s' => $showId, 'n' => $n, 'x' => $exceptId ?? 0]);
    }

    public function saveSeason(?int $id, int $showId, array $d): int
    {
        $pdo = Database::pdo();
        $p = ['n' => $d['season_number'], 't' => $d['title'], 'o' => $d['overview'], 'a' => $d['air_date']];
        if ($id === null) {
            $pdo->prepare('INSERT INTO seasons (tv_show_id, season_number, title, overview, air_date) VALUES (:s,:n,:t,:o,:a)')->execute($p + ['s' => $showId]);
            return (int) $pdo->lastInsertId();
        }
        $pdo->prepare('UPDATE seasons SET season_number = :n, title = :t, overview = :o, air_date = :a WHERE id = :id')->execute($p + ['id' => $id]);
        return $id;
    }

    public function deleteSeason(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM seasons WHERE id = :id')->execute(['id' => $id]);
    }

    public function episodes(int $seasonId): array
    {
        return Database::all('SELECT * FROM episodes WHERE season_id = :id ORDER BY episode_number', ['id' => $seasonId]);
    }

    /** Episode with its show and season number, for redirects and permission-free lookups. */
    public function episode(int $id): ?array
    {
        return Database::one('SELECT e.*, se.tv_show_id, se.season_number FROM episodes e JOIN seasons se ON se.id = e.season_id WHERE e.id = :id', ['id' => $id]);
    }

    public function episodeNumberTaken(int $seasonId, int $n, ?int $exceptId): bool
    {
        return (bool) Database::one('SELECT id FROM episodes WHERE season_id = :s AND episode_number = :n AND id <> :x', ['s' => $seasonId, 'n' => $n, 'x' => $exceptId ?? 0]);
    }

    public function saveEpisode(?int $id, int $seasonId, array $d): int
    {
        $pdo = Database::pdo();
        $p = ['n' => $d['episode_number'], 't' => $d['title'], 'o' => $d['overview'], 'a' => $d['air_date'], 'r' => $d['runtime_minutes']];
        if ($id === null) {
            $pdo->prepare('INSERT INTO episodes (season_id, episode_number, title, overview, air_date, runtime_minutes) VALUES (:s,:n,:t,:o,:a,:r)')->execute($p + ['s' => $seasonId]);
            return (int) $pdo->lastInsertId();
        }
        $pdo->prepare('UPDATE episodes SET episode_number = :n, title = :t, overview = :o, air_date = :a, runtime_minutes = :r WHERE id = :id')->execute($p + ['id' => $id]);
        return $id;
    }

    public function deleteEpisode(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM episodes WHERE id = :id')->execute(['id' => $id]);
    }
}

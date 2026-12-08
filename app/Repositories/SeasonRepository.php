<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class SeasonRepository
{
    public function forShow(int $showId): array
    {
        return Database::all(
            'SELECT s.id, s.season_number, s.title, s.overview, (SELECT COUNT(*) FROM episodes e WHERE e.season_id = s.id) AS episode_count
             FROM seasons s WHERE s.tv_show_id = :id ORDER BY s.season_number',
            ['id' => $showId]
        );
    }

    public function episodes(int $seasonId): array
    {
        return Database::all(
            'SELECT id, episode_number, title, overview, air_date, runtime_minutes FROM episodes WHERE season_id = :id ORDER BY episode_number',
            ['id' => $seasonId]
        );
    }

    public function episodesBySeason(int $showId): array
    {
        $rows = Database::all(
            'SELECT e.id, e.season_id, e.episode_number, e.title, e.overview, e.air_date, e.runtime_minutes
             FROM episodes e
             JOIN seasons s ON s.id = e.season_id
             WHERE s.tv_show_id = :id
             ORDER BY s.season_number, e.episode_number',
            ['id' => $showId]
        );
        $episodes = [];
        foreach ($rows as $episode) {
            $episodes[(int) $episode['season_id']][] = $episode;
        }
        return $episodes;
    }

    public function episodeOptions(int $showId): array
    {
        return Database::all(
            'SELECT s.season_number, e.episode_number, e.title
             FROM seasons s JOIN episodes e ON e.season_id = s.id
             WHERE s.tv_show_id = :id
             ORDER BY s.season_number, e.episode_number',
            ['id' => $showId]
        );
    }
}

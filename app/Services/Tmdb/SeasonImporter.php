<?php
declare(strict_types=1);
namespace App\Services\Tmdb;

use App\Core\Database;
use App\Repositories\AdminSeasonRepository;

/** Imports a TMDB series' seasons and episodes into an existing show. Existing season/episode numbers are never overwritten. */
final class SeasonImporter
{
    private const MAX_SEASONS = 40;

    /** @return array{seasons:int,episodes:int,error:?string} */
    public function import(int $showId, int $tmdbId, TmdbClient $client, ?array $seriesData = null): array
    {
        $repo = new AdminSeasonRepository();
        $result = ['seasons' => 0, 'episodes' => 0, 'error' => null];
        try {
            $series = $seriesData ?? $client->get("/tv/$tmdbId", ['append_to_response' => 'credits,videos', 'language' => 'en-US'], 86400);
            $seasons = array_slice(TmdbMapper::seasonSummary($series), 0, self::MAX_SEASONS);
            $existingRows = $repo->seasons($showId);
            $existing = array_column($existingRows, 'id', 'season_number');
            $existingByNumber = array_column($existingRows, null, 'season_number');
            $seasonsToFetch = [];
            foreach ($seasons as $season) {
                $local = $existingByNumber[$season['number']] ?? null;
                if ($local === null || (int) $local['episode_count'] < $season['episodes']) {
                    $seasonsToFetch[] = $season;
                }
            }
            $seasonDetails = [];
            foreach (array_chunk($seasonsToFetch, 20) as $chunk) {
                $append = implode(',', array_map(static fn ($season) => 'season/' . $season['number'], $chunk));
                try {
                    $appended = $client->get("/tv/$tmdbId", ['append_to_response' => $append, 'language' => 'en-US'], 86400);
                } catch (TmdbException $e) {
                    if (!in_array($e->kind, ['bad_response', 'not_found'], true)) { throw $e; }
                    continue;
                }
                foreach ($chunk as $season) {
                    $details = $this->appendedSeason($appended, $season['number']);
                    if (is_array($details) && isset($details['episodes']) && is_array($details['episodes'])) {
                        $seasonDetails[$season['number']] = $details;
                    }
                }
            }
            foreach ($seasons as $s) {
                $local = $existingByNumber[$s['number']] ?? null;
                if ($local !== null && (int) $local['episode_count'] >= $s['episodes']) { continue; }
                $raw = $seasonDetails[$s['number']] ?? $client->get("/tv/$tmdbId/season/{$s['number']}", ['language' => 'en-US'], 86400);
                $episodes = TmdbMapper::episodes($raw);
                $pdo = Database::pdo();
                $pdo->beginTransaction();
                try {
                    $seasonId = $existing[$s['number']] ?? null;
                    if ($seasonId === null) {
                        $title = $s['name'] !== null && !preg_match('/^(Season \d+|Specials)$/i', $s['name']) ? $s['name'] : null;
                        $date = !empty($raw['air_date']) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $raw['air_date'], $dm) && checkdate((int) $dm[2], (int) $dm[3], (int) $dm[1]) ? $raw['air_date'] : null;
                        $seasonId = $repo->saveSeason(null, $showId, ['season_number' => $s['number'], 'title' => $title, 'overview' => !empty($raw['overview']) ? str_cut(trim((string) $raw['overview']), 3000) : null, 'air_date' => $date]);
                        $result['seasons']++;
                    }
                    foreach ($episodes as $e) {
                        if (!$repo->episodeNumberTaken((int) $seasonId, $e['episode_number'], null)) {
                            $repo->saveEpisode(null, (int) $seasonId, $e);
                            $result['episodes']++;
                        }
                    }
                    $pdo->commit();
                } catch (\Throwable $e) {
                    $pdo->rollBack();
                    throw $e;
                }
            }
        } catch (TmdbException $e) {
            $result['error'] = $e->getMessage();
        }
        return $result;
    }

    private function appendedSeason(array $response, int $number): ?array
    {
        foreach (['season/' . $number, 'season_' . $number, 'season' . $number, '/season/' . $number] as $key) {
            if (isset($response[$key]) && is_array($response[$key])) { return $response[$key]; }
        }
        if (isset($response['season']) && is_array($response['season'])) {
            $season = $response['season'][$number] ?? $response['season'][(string) $number] ?? null;
            if (is_array($season)) { return $season; }
        }
        return null;
    }
}

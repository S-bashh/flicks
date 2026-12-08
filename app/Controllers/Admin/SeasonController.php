<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Database, Request, View};
use App\Repositories\{AdminSeasonRepository, AdminTitleRepository};
use App\Services\{ActivityLog, TvStructureService};

final class SeasonController
{
    private AdminSeasonRepository $repo;

    public function __construct()
    {
        $this->repo = new AdminSeasonRepository();
    }

    private function back(int $showId, ?int $seasonNo = null): never
    {
        redirect("admin/tv-shows/$showId/edit" . ($seasonNo !== null ? "?season=$seasonNo" : '') . '#episodes');
    }

    private function flush(): void
    {
        \App\Core\Cache::flush();
    }

    private function season(string $id): array
    {
        $s = ctype_digit($id) ? $this->repo->season((int) $id) : null;
        if (!$s) { View::notFound(); exit; }
        return $s;
    }

    private function episode(string $id): array
    {
        $e = ctype_digit($id) ? $this->repo->episode((int) $id) : null;
        if (!$e) { View::notFound(); exit; }
        return $e;
    }

    public function storeSeason(Request $r, string $id): void
    {
        $show = ctype_digit($id) ? (new AdminTitleRepository('tv_show'))->find((int) $id) : null;
        if (!$show) { View::notFound(); return; }
        [$d, $errors] = TvStructureService::season($_POST, (int) $show['id'], null, $this->repo);
        if ($errors) { flash('error', 'Season not saved: ' . implode(' ', $errors)); $this->back((int) $show['id']); }
        $sid = $this->repo->saveSeason(null, (int) $show['id'], $d);
        ActivityLog::log(Auth::id(), 'season.created', 'season', $sid, ['show' => $show['title'], 'season' => $d['season_number']]);
        $this->flush();
        flash('success', 'Season added.');
        $this->back((int) $show['id'], $d['season_number']);
    }

    public function updateSeason(Request $r, string $id): void
    {
        $se = $this->season($id);
        [$d, $errors] = TvStructureService::season($_POST, (int) $se['tv_show_id'], (int) $se['id'], $this->repo);
        if ($errors) { flash('error', 'Season not saved: ' . implode(' ', $errors)); $this->back((int) $se['tv_show_id'], (int) $se['season_number']); }
        $this->repo->saveSeason((int) $se['id'], (int) $se['tv_show_id'], $d);
        ActivityLog::log(Auth::id(), 'season.updated', 'season', (int) $se['id'], ['season' => $d['season_number']]);
        $this->flush();
        flash('success', 'Season saved.');
        $this->back((int) $se['tv_show_id'], $d['season_number']);
    }

    public function destroySeason(Request $r, string $id): void
    {
        $se = $this->season($id);
        $this->repo->deleteSeason((int) $se['id']);
        ActivityLog::log(Auth::id(), 'season.deleted', 'season', (int) $se['id'], ['season' => $se['season_number']]);
        $this->flush();
        flash('success', 'Season deleted with its episodes and download sources.');
        $this->back((int) $se['tv_show_id']);
    }

    public function storeEpisode(Request $r, string $id): void
    {
        $se = $this->season($id);
        [$d, $errors] = TvStructureService::episode($_POST, (int) $se['id'], null, $this->repo);
        if ($errors) { flash('error', 'Episode not saved: ' . implode(' ', $errors)); $this->back((int) $se['tv_show_id'], (int) $se['season_number']); }
        $eid = $this->repo->saveEpisode(null, (int) $se['id'], $d);
        ActivityLog::log(Auth::id(), 'episode.created', 'episode', $eid, ['season' => $se['season_number'], 'episode' => $d['episode_number']]);
        $this->flush();
        flash('success', 'Episode added. You can now add download sources to it.');
        $this->back((int) $se['tv_show_id'], (int) $se['season_number']);
    }

    public function updateEpisode(Request $r, string $id): void
    {
        $e = $this->episode($id);
        [$d, $errors] = TvStructureService::episode($_POST, (int) $e['season_id'], (int) $e['id'], $this->repo);
        if ($errors) { flash('error', 'Episode not saved: ' . implode(' ', $errors)); $this->back((int) $e['tv_show_id'], (int) $e['season_number']); }
        $this->repo->saveEpisode((int) $e['id'], (int) $e['season_id'], $d);
        ActivityLog::log(Auth::id(), 'episode.updated', 'episode', (int) $e['id'], ['episode' => $d['episode_number']]);
        $this->flush();
        flash('success', 'Episode saved.');
        $this->back((int) $e['tv_show_id'], (int) $e['season_number']);
    }

    public function destroyEpisode(Request $r, string $id): void
    {
        $e = $this->episode($id);
        $this->repo->deleteEpisode((int) $e['id']);
        ActivityLog::log(Auth::id(), 'episode.deleted', 'episode', (int) $e['id'], ['episode' => $e['episode_number']]);
        $this->flush();
        flash('success', 'Episode deleted with its download sources.');
        $this->back((int) $e['tv_show_id'], (int) $e['season_number']);
    }
}

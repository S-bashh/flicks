<?php
declare(strict_types=1);
namespace App\Services;

use App\Repositories\AdminSeasonRepository;

/** Validation for seasons and episodes. */
final class TvStructureService
{
    /** @return array{0:array,1:string[]} */
    public static function season(array $p, int $showId, ?int $id, AdminSeasonRepository $repo): array
    {
        $errors = [];
        $n = trim((string) ($p['season_number'] ?? ''));
        if (!ctype_digit($n) || (int) $n > 200) { $errors[] = 'Season number must be 0–200 (0 is for specials).'; }
        elseif ($repo->seasonNumberTaken($showId, (int) $n, $id)) { $errors[] = "Season $n already exists for this show."; }
        $title = str_cut(trim((string) ($p['title'] ?? '')), 160);
        $overview = str_cut(trim((string) ($p['overview'] ?? '')), 3000);
        $air = TitleForm::date((string) ($p['air_date'] ?? ''), $errors, 'air date');
        return [['season_number' => (int) $n, 'title' => $title ?: null, 'overview' => $overview ?: null, 'air_date' => $air], $errors];
    }

    /** @return array{0:array,1:string[]} */
    public static function episode(array $p, int $seasonId, ?int $id, AdminSeasonRepository $repo): array
    {
        $errors = [];
        $n = trim((string) ($p['episode_number'] ?? ''));
        if (!ctype_digit($n) || (int) $n < 1 || (int) $n > 9999) { $errors[] = 'Episode number must be between 1 and 9999.'; }
        elseif ($repo->episodeNumberTaken($seasonId, (int) $n, $id)) { $errors[] = "Episode $n already exists in this season."; }
        $title = str_cut(trim((string) ($p['title'] ?? '')), 255);
        if ($title === '') { $errors[] = 'An episode title is required.'; }
        $overview = str_cut(trim((string) ($p['overview'] ?? '')), 3000);
        $air = TitleForm::date((string) ($p['air_date'] ?? ''), $errors, 'air date');
        $rt = trim((string) ($p['runtime_minutes'] ?? ''));
        $runtime = null;
        if ($rt !== '') {
            if (!ctype_digit($rt) || (int) $rt < 1 || (int) $rt > 1000) { $errors[] = 'Runtime must be 1–1000 minutes.'; } else { $runtime = (int) $rt; }
        }
        return [['episode_number' => (int) $n, 'title' => $title, 'overview' => $overview ?: null, 'air_date' => $air, 'runtime_minutes' => $runtime], $errors];
    }
}

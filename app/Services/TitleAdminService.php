<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Repositories\{AdminGenreRepository, AdminTitleRepository};

final class TitleAdminService
{
    private AdminTitleRepository $repo;
    private bool $tv;

    /** @param 'movie'|'tv_show' $type */
    public function __construct(private string $type = 'movie')
    {
        $this->tv = $type === 'tv_show';
        $this->repo = new AdminTitleRepository($type);
    }

    /** @return string|false '' when empty, the 11-char id when valid, false when invalid */
    public static function parseTrailer(string $v): string|false
    {
        $v = trim($v);
        if ($v === '') { return ''; }
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $v)) { return $v; }
        if (preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[&?#/].*)?$~i', $v, $m)) { return $m[1]; }
        return false;
    }

    /** @return array{0:array,1:string[],2:int[],3:array} row, errors, genre ids, cast pairs */
    public function validate(array $p, ?int $id): array
    {
        $s = static fn (string $k, int $max) => str_cut(trim((string) ($p[$k] ?? '')), $max);
        $errors = [];
        $row = [
            'title' => $s('title', 255), 'original_title' => $s('original_title', 255) ?: null, 'alt_titles' => $s('alt_titles', 500) ?: null,
            'synopsis' => $s('synopsis', 5000) ?: null, 'country' => $s('country', 80) ?: null, 'language' => $s('language', 40) ?: null,
        ];
        if ($row['title'] === '') { $errors[] = 'A title is required.'; }

        $slugIn = strtolower(trim((string) ($p['slug'] ?? '')));
        if ($slugIn !== '') {
            if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slugIn) || strlen($slugIn) > 150) { $errors[] = 'The URL slug may only contain lowercase letters, numbers and single dashes.'; }
            elseif ($this->repo->slugTaken($slugIn, $id)) { $errors[] = 'That URL slug is already used by another title.'; }
            $row['slug'] = $slugIn;
        } elseif ($id !== null && ($existing = $this->repo->find($id))) {
            $row['slug'] = $existing['slug'];          // never change a live URL just because the field was left blank
        } else {
            $row['slug'] = $row['title'] !== '' ? $this->repo->uniqueSlug(Slugger::make($row['title']), $id) : '';
        }

        $dateKey = $this->tv ? 'first_air_date' : 'release_date';
        $yearKey = $this->tv ? 'first_air_year' : 'release_year';
        $date = TitleForm::date((string) ($p[$dateKey] ?? ''), $errors, $this->tv ? 'first air date' : 'release date');
        $row[$dateKey] = $date;
        $row[$yearKey] = $date ? (int) substr($date, 0, 4) : null;
        if ($this->tv) {
            $row['series_info'] = $s('series_info', 500) ?: null;
        } else {
            $row['director'] = $s('director', 160) ?: null;
            $row['production_info'] = $s('production_info', 500) ?: null;
            $rt = trim((string) ($p['runtime_minutes'] ?? ''));
            $row['runtime_minutes'] = null;
            if ($rt !== '') {
                if (!ctype_digit($rt) || (int) $rt < 1 || (int) $rt > 1000) { $errors[] = 'Runtime must be 1–1000 minutes.'; } else { $row['runtime_minutes'] = (int) $rt; }
            }
        }
        $row['rating'] = 0.0;
        $rating = trim((string) ($p['rating'] ?? ''));
        if ($rating !== '') {
            if (!is_numeric($rating) || (float) $rating < 0 || (float) $rating > 10) { $errors[] = 'Rating must be between 0 and 10.'; } else { $row['rating'] = round((float) $rating, 1); }
        }
        $row['popularity'] = 0.0;
        $pop = trim((string) ($p['popularity'] ?? ''));
        if ($pop !== '') {
            if (!is_numeric($pop) || (float) $pop < 0 || (float) $pop > 100000) { $errors[] = 'Popularity must be between 0 and 100000.'; } else { $row['popularity'] = round((float) $pop, 3); }
        }
        $tm = trim((string) ($p['tmdb_id'] ?? ''));
        if ($tm !== '') {
            if (!ctype_digit($tm) || strlen($tm) > 10) { $errors[] = 'The TMDB id is invalid.'; $tm = ''; }
            $row['tmdb_id'] = $tm !== '' ? (int) $tm : null;
        } else {
            $row['tmdb_id'] = $id !== null ? ($this->repo->find($id)['tmdb_id'] ?? null) : null;   // editing must not wipe the link to TMDB
        }
        $row['status'] = in_array($p['status'] ?? '', ['draft', 'published', 'archived'], true) ? $p['status'] : 'draft';
        $yt = self::parseTrailer((string) ($p['trailer'] ?? ''));
        if ($yt === false) { $errors[] = 'Enter a YouTube link or an 11-character video ID for the trailer.'; $yt = ''; }
        $row['trailer_youtube_id'] = $yt ?: null;

        $genreIds = (new AdminGenreRepository())->validIds((array) ($p['genres'] ?? []));

        $cast = TitleForm::cast((string) ($p['cast'] ?? ''), $errors);
        return [$row, $errors, $genreIds, $cast];
    }

    /** @return array{0:string[],1:?int,2:array} errors, saved id, form values for re-display */
    public function save(?int $id, array $post, array $files, ?int $userId): array
    {
        [$row, $errors, $genreIds, $cast] = $this->validate($post, $id);
        $current = $id ? $this->repo->find($id) : null;
        $created = [];
        foreach (['poster', 'backdrop'] as $k) {
            $row[$k . '_path'] = TitleForm::image($k, $current[$k . '_path'] ?? null, $post, $files, $errors, $created);
        }
        $form = $row + ['genre_ids' => $genreIds, 'cast_text' => (string) ($post['cast'] ?? ''), 'trailer' => (string) ($post['trailer'] ?? '')];
        if ($errors) {
            foreach ($created as $c) { ImageUploader::deleteLocal($c); }
            return [$errors, null, $form];
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $mid = $this->repo->save($id, $row, $userId);
            $this->repo->syncGenres($mid, $genreIds);
            $this->repo->syncCast($mid, $cast);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            foreach ($created as $c) { ImageUploader::deleteLocal($c); }
            throw $e;
        }
        if ($current) {
            foreach (['poster_path', 'backdrop_path'] as $c) {
                if (($current[$c] ?? null) !== $row[$c]) { ImageUploader::deleteLocal($current[$c]); }
            }
        }
        ActivityLog::log($userId, $id ? $this->type . '.updated' : $this->type . '.created', $this->type, $mid, ['title' => $row['title'], 'status' => $row['status']]);
        return [[], $mid, $form];
    }

    public function delete(int $id, ?int $userId): bool
    {
        $m = $this->repo->find($id);
        if (!$m) { return false; }
        $this->repo->delete($id);
        ImageUploader::deleteLocal($m['poster_path']);
        ImageUploader::deleteLocal($m['backdrop_path']);
        ActivityLog::log($userId, $this->type . '.deleted', $this->type, $id, ['title' => $m['title']]);
        return true;
    }
}

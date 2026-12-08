<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};
use App\Repositories\{AdminGenreRepository, AdminTitleRepository};
use App\Services\{ActivityLog, TitleAdminService};
use App\Services\Tmdb\{SeasonImporter, TmdbClient, TmdbException, TmdbMapper};

/** Search or browse TMDB lists, then publish selected titles directly. */
final class ImportController
{
    private const TYPES = ['movie' => 'movie', 'tv' => 'tv_show'];
    private const MAX_BULK_IMPORT = 20;
    private const COLLECTIONS = [
        'movie' => [
            'trending-day' => ['label' => 'Trending movies today', 'path' => '/trending/movie/day'],
            'trending-week' => ['label' => 'Trending movies this week', 'path' => '/trending/movie/week'],
            'popular' => ['label' => 'Popular movies', 'path' => '/movie/popular'],
            'top-rated' => ['label' => 'Top-rated movies', 'path' => '/movie/top_rated'],
            'now-playing' => ['label' => 'Movies now playing', 'path' => '/movie/now_playing'],
            'upcoming' => ['label' => 'Upcoming movies', 'path' => '/movie/upcoming'],
        ],
        'tv' => [
            'trending-day' => ['label' => 'Trending TV shows today', 'path' => '/trending/tv/day'],
            'trending-week' => ['label' => 'Trending TV shows this week', 'path' => '/trending/tv/week'],
            'popular' => ['label' => 'Popular TV shows', 'path' => '/tv/popular'],
            'top-rated' => ['label' => 'Top-rated TV shows', 'path' => '/tv/top_rated'],
            'airing-today' => ['label' => 'TV shows airing today', 'path' => '/tv/airing_today'],
            'on-the-air' => ['label' => 'TV shows currently on the air', 'path' => '/tv/on_the_air'],
        ],
    ];

    private function type(string $t): ?string
    {
        return self::TYPES[$t] ?? null;
    }

    private function flush(): void
    {
        \App\Core\Cache::flush();
    }

    private function backToImport(string $type, string $q, string $collection): never
    {
        $params = ['type' => $type];
        if ($q !== '') { $params['q'] = $q; }
        if (preg_match('/^(movie|tv):[a-z-]+$/', $collection)) { $params['collection'] = $collection; }
        redirect('admin/import?' . http_build_query($params));
    }

    public function index(Request $r): void
    {
        $t = (string) ($r->query()['type'] ?? 'movie');
        $t = isset(self::TYPES[$t]) ? $t : 'movie';
        $q = str_cut(trim((string) ($r->query()['q'] ?? '')), 100);
        $collection = str_cut(trim((string) ($r->query()['collection'] ?? '')), 50);
        $results = null;
        $error = null;
        $collectionPath = null;
        $collectionLabel = null;
        if ($collection !== '') {
            $parts = explode(':', $collection, 2);
            if (count($parts) !== 2 || !isset(self::TYPES[$parts[0]], self::COLLECTIONS[$parts[0]][$parts[1]])) {
                $error = 'Choose a supported TMDB list.';
            } else {
                [$t, $collectionKey] = $parts;
                $collectionPath = self::COLLECTIONS[$t][$collectionKey]['path'];
                $collectionLabel = self::COLLECTIONS[$t][$collectionKey]['label'];
                $q = '';
            }
        }
        if (TmdbClient::enabled() && $error === null && ($collectionPath !== null || $q !== '')) {
            if ($collectionPath !== null) {
                try {
                    $data = (new TmdbClient(Auth::id()))->get($collectionPath, ['language' => 'en-US', 'page' => 1], 1800, !empty($r->query()['refresh']));
                    $results = array_slice(array_values(array_filter((array) ($data['results'] ?? []), static fn ($x) => is_array($x) && isset($x['id']) && is_int($x['id']))), 0, self::MAX_BULK_IMPORT);
                } catch (TmdbException $e) {
                    $error = $e->getMessage();
                }
            } elseif (str_len($q) < 2) {
                $error = 'Enter at least 2 characters.';
            } else {
                try {
                    $data = (new TmdbClient(Auth::id()))->get('/search/' . $t, ['query' => $q, 'include_adult' => 'false', 'language' => 'en-US', 'page' => 1], 3600, !empty($r->query()['refresh']));
                    $results = array_slice(array_values(array_filter((array) ($data['results'] ?? []), static fn ($x) => is_array($x) && isset($x['id']) && is_int($x['id']))), 0, self::MAX_BULK_IMPORT);
                } catch (TmdbException $e) {
                    $error = $e->getMessage();
                }
            }
            if ($results !== null) {
                $imported = (new AdminTitleRepository(self::TYPES[$t]))->importedMap(array_column($results, 'id'));
            }
        }
        $collectionOptions = [];
        foreach (self::COLLECTIONS as $optionType => $options) {
            foreach ($options as $key => $option) {
                $collectionOptions[$optionType . ':' . $key] = $option['label'];
            }
        }
        $imported = $imported ?? [];
        $newItems = [];
        foreach ($results ?? [] as $result) {
            if (!isset($imported[$result['id']])) { $newItems[] = $result; }
        }
        View::render('admin/import/index', [
            'title' => 'Import from TMDB | FLICKS Admin', 'robots' => 'noindex,nofollow', 'nav' => 'import',
            'type' => $t, 'q' => $q, 'collection' => $collection, 'collectionLabel' => $collectionLabel,
            'collectionOptions' => $collectionOptions, 'results' => $results, 'imported' => $imported, 'newItems' => $newItems,
            'error' => $error, 'enabled' => TmdbClient::enabled(),
        ], 'layouts/admin');
    }

    public function bulkStore(Request $r, string $type): void
    {
        $internal = $this->type($type);
        if (!$internal) { View::notFound(); return; }

        $q = str_cut(trim((string) ($_POST['q'] ?? '')), 100);
        $collection = str_cut(trim((string) ($_POST['collection'] ?? '')), 50);
        $rawIds = $_POST['ids'] ?? null;
        $limit = self::MAX_BULK_IMPORT;
        if (!is_array($rawIds) || !$rawIds || count($rawIds) > $limit) {
            flash('error', 'Select between 1 and ' . $limit . ' titles to import.');
            $this->backToImport($type, $q, $collection);
        }

        $ids = [];
        foreach ($rawIds as $value) {
            if ((!is_string($value) && !is_int($value)) || !ctype_digit((string) $value) || strlen((string) $value) > 10 || (int) $value < 1) {
                flash('error', 'The selected TMDB IDs are invalid. Please select titles from the search results.');
                $this->backToImport($type, $q, $collection);
            }
            $ids[] = (int) $value;
        }
        $ids = array_values(array_unique($ids));

        $repo = new AdminTitleRepository($internal);
        $existing = $repo->importedMap($ids);
        $genres = (new AdminGenreRepository())->all();
        $client = new TmdbClient(Auth::id());
        $added = 0;
        $skipped = count($existing);
        $existingTvCount = 0;
        $seasonCount = 0;
        $episodeCount = 0;
        $issues = [];
        $notProcessed = 0;

        foreach ($ids as $index => $id) {
            if (isset($existing[$id])) {
                if ($internal === 'tv_show') {
                    $seasonResult = (new SeasonImporter())->import($existing[$id], $id, $client);
                    $existingTvCount++;
                    $seasonCount += $seasonResult['seasons'];
                    $episodeCount += $seasonResult['episodes'];
                    if ($seasonResult['error']) {
                        $issues[] = "TMDB #$id seasons/episodes: " . $seasonResult['error'];
                        $notProcessed = count($ids) - $index - 1;
                        break;
                    }
                }
                continue;
            }
            try {
                $data = $client->get("/$type/$id", ['append_to_response' => 'credits,videos', 'language' => 'en-US'], 86400);
            } catch (TmdbException $e) {
                $issues[] = "TMDB #$id: " . $e->getMessage();
                if (in_array($e->kind, ['rate_limit', 'budget', 'network'], true)) {
                    $notProcessed = count($ids) - $index - 1;
                    break;
                }
                continue;
            }

            [$form] = $internal === 'movie' ? TmdbMapper::movie($data, $genres) : TmdbMapper::tv($data, $genres);
            $yearKey = $internal === 'movie' ? 'release_year' : 'first_air_year';
            $similar = $repo->similar((string) $form['title'], $form[$yearKey] ?? null);
            if ($similar) {
                $skipped++;
                $issues[] = $form['title'] . ': a similar catalogue entry already exists; skipped.';
                continue;
            }

            $post = $form;
            $post['tmdb_id'] = (string) $id;
            $post['slug'] = '';
            $post['genres'] = $form['genre_ids'] ?? [];
            $post['cast'] = $form['cast_text'] ?? '';
            $post['trailer'] = $form['trailer'] ?? '';
            $post['status'] = 'published';

            try {
                [$errors, $newId] = (new TitleAdminService($internal))->save(null, $post, [], Auth::id());
            } catch (\PDOException $e) {
                if (($e->errorInfo[1] ?? 0) === 1062) {
                    $skipped++;
                    continue;
                }
                throw $e;
            }
            if ($errors || $newId === null) {
                $issues[] = $form['title'] . ': ' . ($errors ? implode(' ', $errors) : 'The title could not be saved.');
                continue;
            }
            $added++;

            if ($internal === 'tv_show' && $newId !== null) {
                $seasonResult = (new SeasonImporter())->import($newId, $id, $client, $data);
                $seasonCount += $seasonResult['seasons'];
                $episodeCount += $seasonResult['episodes'];
                if ($seasonResult['error']) {
                    $issues[] = $form['title'] . ' seasons/episodes: ' . $seasonResult['error'];
                    $notProcessed = count($ids) - $index - 1;
                    break;
                }
            }
        }

        if ($added || $seasonCount || $episodeCount) { $this->flush(); }
        $summary = [];
        if ($added) { $summary[] = "Published $added title(s)."; }
        if ($seasonCount || $episodeCount) { $summary[] = "Also added $seasonCount season(s) and $episodeCount episode(s)."; }
        elseif ($existingTvCount && !$issues) { $summary[] = "Checked $existingTvCount existing show(s); no missing season or episode data was found."; }
        if ($skipped) { $summary[] = "Skipped $skipped already-imported or possible duplicate title(s)."; }
        if ($issues) { $summary[] = implode(' ', $issues); }
        if ($notProcessed) { $summary[] = "$notProcessed selected title(s) were not processed; retry them after checking the TMDB message."; }
        $kind = $issues || $notProcessed ? 'warning' : ($added || $seasonCount || $episodeCount ? 'success' : 'info');
        flash($kind, $summary ? implode(' ', $summary) : 'No titles were imported.');
        $this->backToImport($type, $q, $collection);
    }

    public function store(Request $r, string $type, string $id): void
    {
        $internal = $this->type($type);
        if (!$internal || !ctype_digit($id) || strlen($id) > 10) { View::notFound(); return; }
        $repo = new AdminTitleRepository($internal);
        $q = str_cut(trim((string) ($_POST['q'] ?? '')), 100);
        $collection = str_cut(trim((string) ($_POST['collection'] ?? '')), 50);
        $tmdbId = (int) $id;
        if ($existing = $repo->findByTmdb((int) $id)) {
            if ($internal === 'tv_show') {
                $res = (new SeasonImporter())->import((int) $existing['id'], $tmdbId, new TmdbClient(Auth::id()));
                $this->flush();
                $msg = $res['seasons'] || $res['episodes']
                    ? "Already imported. Added {$res['seasons']} season(s) and {$res['episodes']} episode(s)."
                    : 'Already imported; no missing season or episode data was found.';
                if ($res['error']) { flash('warning', $msg . ' Season import stopped early: ' . $res['error']); }
                else { flash('success', $msg); }
            } else {
                flash('info', 'This title was already imported.');
            }
            $this->backToImport($type, $q, $collection);
        }
        try {
            $data = (new TmdbClient(Auth::id()))->get("/$type/$id", ['append_to_response' => 'credits,videos', 'language' => 'en-US'], 86400);
        } catch (TmdbException $e) {
            flash('error', $e->getMessage());
            $this->backToImport($type, $q, $collection);
        }

        [$form] = $internal === 'movie'
            ? TmdbMapper::movie($data, (new AdminGenreRepository())->all())
            : TmdbMapper::tv($data, (new AdminGenreRepository())->all());
        $yearKey = $internal === 'movie' ? 'release_year' : 'first_air_year';
        if ($repo->similar((string) $form['title'], $form[$yearKey] ?? null)) {
            flash('warning', $form['title'] . ' already has a similar catalogue entry; skipped to avoid a duplicate.');
            $this->backToImport($type, $q, $collection);
        }

        $post = $form;
        $post['tmdb_id'] = (string) $tmdbId;
        $post['slug'] = '';
        $post['genres'] = $form['genre_ids'] ?? [];
        $post['cast'] = $form['cast_text'] ?? '';
        $post['trailer'] = $form['trailer'] ?? '';
        $post['status'] = 'published';
        try {
            [$errors, $newId] = (new TitleAdminService($internal))->save(null, $post, [], Auth::id());
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                flash('info', 'This title was imported a moment ago; skipped as a duplicate.');
                $this->backToImport($type, $q, $collection);
            }
            throw $e;
        }
        if ($errors || $newId === null) {
            flash('error', $form['title'] . ': ' . ($errors ? implode(' ', $errors) : 'The title could not be saved.'));
            $this->backToImport($type, $q, $collection);
        }
        $this->flush();
        ActivityLog::log(Auth::id(), $internal . '.imported', $internal, $newId, ['tmdb_id' => $tmdbId]);
        $msg = 'Published ' . $form['title'] . ' from TMDB.';
        $kind = 'success';
        if ($internal === 'tv_show') {
            $res = (new SeasonImporter())->import($newId, $tmdbId, new TmdbClient(Auth::id()), $data);
            $msg .= " Added {$res['seasons']} seasons and {$res['episodes']} episodes.";
            if ($res['error']) { $kind = 'warning'; $msg .= ' The season import stopped early: ' . $res['error'] . ' You can retry syncing from this page.'; }
            $this->flush();
        }
        flash($kind, $msg);
        $this->backToImport($type, $q, $collection);
    }
}

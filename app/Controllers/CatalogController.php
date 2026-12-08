<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Request, View};
use App\Repositories\{CatalogRepository, LibraryRepository, SeasonRepository};

final class CatalogController
{
    public function movies(Request $r): void   { $this->index($r, 'movie', 'Movies'); }
    public function tvShows(Request $r): void  { $this->index($r, 'tv_show', 'TV Shows'); }

    private function index(Request $r, string $type, string $label): void
    {
        $repo = new CatalogRepository($type);
        $filters = CatalogRepository::filtersFrom($r->query());
        $page = ctype_digit((string) ($r->query()['page'] ?? '')) ? (int) $r->query()['page'] : 1;
        $result = $repo->paginate($filters, $page);
        $query = array_filter($filters, static fn ($v, $k) => !($k === 'sort' && $v === 'popularity'), ARRAY_FILTER_USE_BOTH);
        View::render('pages/catalogue', [
            'title'       => $label . ($page > 1 ? " — Page $page" : '') . ' | FLICKS',
            'description' => "Browse the full FLICKS $label catalogue.",
            'canonical'   => base_url($repo->route()),
            'robots'      => $filters !== ['sort' => 'popularity'] || $page > 1 ? 'noindex,follow' : null,
            'type'        => $type,
            'label'       => $label,
            'route'       => $repo->route(),
            'query'       => $query,
            'result'      => $result,
        ]);
    }

    public function movie(Request $r, string $slug): void
    {
        $repo = new CatalogRepository('movie');
        $m = $repo->findBySlug($slug);
        if (!$m) { View::notFound(); return; }
        $lib = Auth::check() ? new LibraryRepository() : null;
        $lib?->touchViewed(Auth::id(), 'movie', (int) $m['id']);
        View::render('pages/movie', [
            'saveType'    => 'movie',
            'saved'       => $lib ? $lib->has(Auth::id(), 'movie', (int) $m['id']) : null,
            'title'       => $m['title'] . ($m['release_year'] ? " ({$m['release_year']})" : '') . ' | FLICKS',
            'description' => mb_excerpt((string) $m['synopsis']),
            'canonical'   => base_url('movies/' . $m['slug']),
            'ogImage'     => image_url($m['backdrop_path'] ?: $m['poster_path'], 'w780'),
            'movie'       => $m,
            'genres'      => $repo->genres((int) $m['id']),
            'cast'        => $repo->cast((int) $m['id']),
            'related'     => $repo->related((int) $m['id'], (string) $m['title']),
        ]);
    }

    public function tvShow(Request $r, string $slug): void
    {
        $repo = new CatalogRepository('tv_show');
        $s = $repo->findBySlug($slug);
        if (!$s) { View::notFound(); return; }
        $seasonRepo = new SeasonRepository();
        $seasons = $seasonRepo->forShow((int) $s['id']);
        $episodesBySeason = $seasonRepo->episodesBySeason((int) $s['id']);
        $episodeOptions = $seasonRepo->episodeOptions((int) $s['id']);
        $wanted = ctype_digit((string) ($r->query()['season'] ?? '')) ? (int) $r->query()['season'] : null;
        $current = null;
        foreach ($seasons as $se) {
            if ($current === null || $se['season_number'] === $wanted) { $current = $se; }
        }
        $lib = Auth::check() ? new LibraryRepository() : null;
        $lib?->touchViewed(Auth::id(), 'tv_show', (int) $s['id']);
        View::render('pages/show', [
            'saveType'    => 'tv_show',
            'saved'       => $lib ? $lib->has(Auth::id(), 'tv_show', (int) $s['id']) : null,
            'title'       => $s['title'] . ($s['first_air_year'] ? " ({$s['first_air_year']})" : '') . ' | FLICKS',
            'description' => mb_excerpt((string) $s['synopsis']),
            'canonical'   => base_url('tv-shows/' . $s['slug']),
            'ogImage'     => image_url($s['backdrop_path'] ?: $s['poster_path'], 'w780'),
            'show'        => $s,
            'genres'      => $repo->genres((int) $s['id']),
            'cast'        => $repo->cast((int) $s['id']),
            'seasons'     => $seasons,
            'current'     => $current,
            'episodesBySeason' => $episodesBySeason,
            'episodeOptions' => $episodeOptions,
            'related'     => $repo->related((int) $s['id'], (string) $s['title']),
        ]);
    }
}

function mb_excerpt(string $s, int $len = 155): string
{
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    return preg_match('/^.{0,' . ($len - 1) . '}/su', $s, $m) && strlen($m[0]) < strlen($s) ? rtrim($m[0]) . '…' : $s;
}

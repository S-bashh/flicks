<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Request, View};
use App\Core\Auth;
use App\Repositories\{CatalogRepository, GenreRepository, LibraryRepository, SettingsRepository};

final class SearchController
{
    public function index(Request $r): void
    {
        $q = CatalogRepository::filtersFrom($r->query())['q'] ?? '';
        $movies = $shows = null;
        if ($q !== '') {
            if (Auth::check() && SettingsRepository::get('search_history_enabled', '1') === '1') {
                (new LibraryRepository())->addSearch(Auth::id(), $q);
            }
            $movies = (new CatalogRepository('movie'))->paginate(['q' => $q, 'sort' => 'popularity'], 1, 24);
            $shows  = (new CatalogRepository('tv_show'))->paginate(['q' => $q, 'sort' => 'popularity'], 1, 24);
        }
        View::render('pages/search', [
            'title'  => ($q !== '' ? 'Search: ' . $q : 'Search') . ' | FLICKS',
            'robots' => 'noindex,follow',
            'q'      => $q,
            'movies' => $movies,
            'shows'  => $shows,
            'genres' => (new GenreRepository())->all(),
        ]);
    }

    public function suggest(Request $r): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=60');
        $q = CatalogRepository::filtersFrom($r->query())['q'] ?? '';
        $out = [];
        if (strlen($q) >= 2) {
            foreach (['movie' => 'movies', 'tv_show' => 'tv-shows'] as $type => $route) {
                $res = (new CatalogRepository($type))->paginate(['q' => $q, 'sort' => 'popularity'], 1, 4);
                foreach ($res['items'] as $i) {
                    $out[] = ['title' => $i['title'], 'year' => $i['release_year'], 'kind' => $type === 'movie' ? 'Movie' : 'TV', 'url' => base_url($route . '/' . $i['slug'])];
                }
            }
        }
        echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }
}

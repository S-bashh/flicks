<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Cache, Request, View};
use App\Repositories\{CatalogRepository, GenreRepository, HomepageRepository};

final class HomeController
{
    /** Section key => [catalogue type, sort, route segment]. Unknown keys are ignored. */
    private const ROWS = [
        'trending' => ['movie', 'popularity', 'movies'],
        'latest'   => ['movie', 'release', 'movies'],
        'shows'    => ['tv_show', 'popularity', 'tv-shows'],
        'added'    => ['movie', 'added', 'movies'],
        'top'      => ['movie', 'rating', 'movies'],
    ];

    public function index(Request $req): void
    {
        $data = Cache::remember('home:v5', 300, static function () {
            $home = new HomepageRepository();
            $featured = $home->hero();
            $heroSlides = $home->trending(5);
            if ($featured && ($featured['hero_label'] ?? '') === 'Featured pick') {
                $heroSlides = array_values(array_filter($heroSlides, static fn ($slide) => $slide['route'] !== $featured['route'] || $slide['slug'] !== $featured['slug']));
                array_unshift($heroSlides, $featured);
                $heroSlides = array_slice($heroSlides, 0, 5);
            }
            if (!$heroSlides && $featured) { $heroSlides = [$featured]; }
            $blocks = [];
            foreach ($home->sections(true) as $s) {
                if ($s['section_key'] === 'genres') {
                    $blocks[] = ['key' => 'genres', 'title' => $s['title'], 'genres' => (new GenreRepository())->all()];
                } elseif (isset(self::ROWS[$s['section_key']])) {
                    [$type, $sort, $route] = self::ROWS[$s['section_key']];
                    $blocks[] = ['key' => $s['section_key'], 'title' => $s['title'], 'items' => (new CatalogRepository($type))->top($sort), 'route' => $route];
                }
            }
            return ['heroSlides' => $heroSlides, 'blocks' => $blocks];
        });
        View::render('pages/home', $data + [
            'title'       => 'FLICKS — Discover movies & TV',
            'canonical'   => site_url(),
            'description' => 'Explore trending movies and TV shows, watch trailers, and discover your next favorite on FLICKS.',
            'bodyClass'   => 'home-page',
        ]);
    }
}

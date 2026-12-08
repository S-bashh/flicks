<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Request, View};
use App\Repositories\{CatalogRepository, GenreRepository};

final class GenreController
{
    public function show(Request $r, string $slug): void
    {
        $genre = (new GenreRepository())->findBySlug($slug);
        if (!$genre) { View::notFound(); return; }
        $f = ['genre' => $genre['slug'], 'sort' => 'popularity'];
        View::render('pages/genre', [
            'title'       => $genre['name'] . ' movies & TV shows | FLICKS',
            'description' => 'Discover the best ' . $genre['name'] . ' movies and TV shows on FLICKS.',
            'canonical'   => base_url('genre/' . $genre['slug']),
            'genre'       => $genre,
            'movies'      => (new CatalogRepository('movie'))->paginate($f, 1, 18),
            'shows'       => (new CatalogRepository('tv_show'))->paginate($f, 1, 18),
        ]);
    }
}

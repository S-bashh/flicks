<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\{Cache, Database};

final class GenreRepository
{
    public function all(): array
    {
        return Cache::remember('genres:all', 600, static fn () => Database::all(
            "SELECT g.name, g.slug,
                (SELECT COUNT(*) FROM movie_genres mg JOIN movies m ON m.id = mg.movie_id AND m.status = 'published' WHERE mg.genre_id = g.id)
              + (SELECT COUNT(*) FROM tv_show_genres tg JOIN tv_shows s ON s.id = tg.tv_show_id AND s.status = 'published' WHERE tg.genre_id = g.id) AS total
             FROM genres g ORDER BY g.name"
        ));
    }

    public function findBySlug(string $slug): ?array
    {
        return Database::one('SELECT id, name, slug FROM genres WHERE slug = :s', ['s' => $slug]);
    }
}

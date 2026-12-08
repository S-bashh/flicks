<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class AdminGenreRepository
{
    public function all(): array
    {
        return Database::all(
            "SELECT g.id, g.name, g.slug,
                (SELECT COUNT(*) FROM movie_genres WHERE genre_id = g.id) AS movies,
                (SELECT COUNT(*) FROM tv_show_genres WHERE genre_id = g.id) AS shows
             FROM genres g ORDER BY g.name"
        );
    }

    public function find(int $id): ?array
    {
        return Database::one('SELECT * FROM genres WHERE id = :id', ['id' => $id]);
    }

    public function exists(string $name, string $slug, ?int $exceptId = null): bool
    {
        return (bool) Database::one('SELECT id FROM genres WHERE (name = :n OR slug = :s) AND id <> :x', ['n' => $name, 's' => $slug, 'x' => $exceptId ?? 0]);
    }

    public function create(string $name, string $slug): int
    {
        Database::pdo()->prepare('INSERT INTO genres (name, slug) VALUES (:n,:s)')->execute(['n' => $name, 's' => $slug]);
        return (int) Database::pdo()->lastInsertId();
    }

    public function rename(int $id, string $name, string $slug): void
    {
        Database::pdo()->prepare('UPDATE genres SET name = :n, slug = :s WHERE id = :id')->execute(['n' => $name, 's' => $slug, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM genres WHERE id = :id')->execute(['id' => $id]);
    }

    public function validIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) { return []; }
        $in = implode(',', array_fill(0, count($ids), '?'));
        return array_map('intval', array_column(Database::all("SELECT id FROM genres WHERE id IN ($in)", $ids), 'id'));
    }
}

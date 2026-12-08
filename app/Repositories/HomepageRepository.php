<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

/** Homepage sections and featured (hero) content. */
final class HomepageRepository
{
    public function sections(bool $onlyEnabled = false): array
    {
        return Database::all('SELECT * FROM homepage_sections ' . ($onlyEnabled ? 'WHERE is_enabled = 1 ' : '') . 'ORDER BY sort_order, id');
    }

    public function updateSection(int $id, string $title, int $order, bool $enabled): void
    {
        Database::pdo()->prepare('UPDATE homepage_sections SET title = :t, sort_order = :o, is_enabled = :e WHERE id = :id')
            ->execute(['t' => $title, 'o' => $order, 'e' => $enabled ? 1 : 0, 'id' => $id]);
    }

    /** Active curated hero, or the most popular published title when no curated hero is available. */
    public function hero(): ?array
    {
        foreach (Database::all("SELECT content_type, content_id FROM featured_content WHERE placement = 'hero' AND is_active = 1 ORDER BY sort_order, id") as $f) {
            $row = $f['content_type'] === 'movie'
                ? Database::one("SELECT id, slug, title, synopsis, release_year AS year, runtime_minutes, rating, backdrop_path, 'movies' AS route FROM movies WHERE id = :id AND status = 'published'", ['id' => $f['content_id']])
                : Database::one("SELECT id, slug, title, synopsis, first_air_year AS year, NULL AS runtime_minutes, rating, backdrop_path, 'tv-shows' AS route FROM tv_shows WHERE id = :id AND status = 'published'", ['id' => $f['content_id']]);
            if ($row) {
                $row['hero_label'] = 'Featured pick';
                return $row;
            }
        }
        $row = Database::one(
            "SELECT id, slug, title, synopsis, year, runtime_minutes, rating, backdrop_path, route
             FROM (
               SELECT id, slug, title, synopsis, release_year AS year, runtime_minutes, rating, backdrop_path, popularity, 'movies' AS route
               FROM movies WHERE status = 'published'
               UNION ALL
               SELECT id, slug, title, synopsis, first_air_year AS year, NULL AS runtime_minutes, rating, backdrop_path, popularity, 'tv-shows' AS route
               FROM tv_shows WHERE status = 'published'
             ) trending
             ORDER BY CASE WHEN backdrop_path IS NULL OR backdrop_path = '' THEN 1 ELSE 0 END, popularity DESC, rating DESC, id DESC
             LIMIT 1"
        );
        if ($row) { $row['hero_label'] = 'Trending now'; }
        return $row;
    }

    public function trending(int $limit = 5): array
    {
        $limit = min(max($limit, 1), 10);
        $rows = Database::all(
            "SELECT id, slug, title, synopsis, year, runtime_minutes, rating, backdrop_path, route
             FROM (
               SELECT id, slug, title, synopsis, release_year AS year, runtime_minutes, rating, backdrop_path, popularity, 'movies' AS route
               FROM movies WHERE status = 'published'
               UNION ALL
               SELECT id, slug, title, synopsis, first_air_year AS year, NULL AS runtime_minutes, rating, backdrop_path, popularity, 'tv-shows' AS route
               FROM tv_shows WHERE status = 'published'
             ) trending
             ORDER BY popularity DESC, rating DESC, id DESC
             LIMIT $limit"
        );
        foreach ($rows as &$row) { $row['hero_label'] = 'Trending now'; }
        unset($row);
        return $rows;
    }

    public function featured(): array
    {
        return Database::all(
            "SELECT f.id, f.content_type, f.content_id, f.sort_order, f.is_active,
                    COALESCE(m.title, s.title) AS title, COALESCE(m.status, s.status) AS status
             FROM featured_content f
             LEFT JOIN movies m ON f.content_type = 'movie' AND m.id = f.content_id
             LEFT JOIN tv_shows s ON f.content_type = 'tv_show' AND s.id = f.content_id
             WHERE f.placement = 'hero' ORDER BY f.sort_order, f.id"
        );
    }

    public function candidates(): array
    {
        return Database::all(
            "SELECT * FROM (
               (SELECT 'movie' AS type, id, title FROM movies WHERE status = 'published' ORDER BY id DESC LIMIT 250)
               UNION ALL
               (SELECT 'tv_show', id, title FROM tv_shows WHERE status = 'published' ORDER BY id DESC LIMIT 250)
             ) x ORDER BY title"
        );
    }

    public function titleExists(string $type, int $id): bool
    {
        return (bool) Database::one($type === 'movie' ? 'SELECT id FROM movies WHERE id = :id' : 'SELECT id FROM tv_shows WHERE id = :id', ['id' => $id]);
    }

    public function addFeatured(string $type, int $id, int $order): void
    {
        Database::pdo()->prepare("INSERT INTO featured_content (content_type, content_id, placement, sort_order, is_active) VALUES (:t,:i,'hero',:o,1)")->execute(['t' => $type, 'i' => $id, 'o' => $order]);
    }

    public function featuredExists(string $type, int $id): bool
    {
        return (bool) Database::one("SELECT id FROM featured_content WHERE placement = 'hero' AND content_type = :t AND content_id = :i", ['t' => $type, 'i' => $id]);
    }

    public function updateFeatured(int $id, int $order, bool $active): void
    {
        Database::pdo()->prepare('UPDATE featured_content SET sort_order = :o, is_active = :a WHERE id = :id')->execute(['o' => $order, 'a' => $active ? 1 : 0, 'id' => $id]);
    }

    public function deleteFeatured(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM featured_content WHERE id = :id')->execute(['id' => $id]);
    }
}

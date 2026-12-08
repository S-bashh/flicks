<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class SitemapRepository
{
    private const TABLES = ['movies' => 'movies', 'tv' => 'tv_shows'];

    public function count(string $kind): int
    {
        return (int) Database::one('SELECT COUNT(*) AS n FROM ' . self::TABLES[$kind] . " WHERE status = 'published'")['n'];
    }

    /** @return array<int,array{slug:string,updated_at:string}> */
    public function slugs(string $kind, int $offset, int $limit): array
    {
        return Database::all('SELECT slug, updated_at FROM ' . self::TABLES[$kind] . " WHERE status = 'published' ORDER BY id LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset);
    }

    public function genreSlugs(): array
    {
        return array_column(Database::all('SELECT slug FROM genres ORDER BY slug'), 'slug');
    }
}

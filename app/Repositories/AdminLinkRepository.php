<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

/** Download links for movies and episodes; table/column names come from a fixed map, never from input. */
final class AdminLinkRepository
{
    private const MAP = [
        'movie'   => ['table' => 'movie_download_links',   'fk' => 'movie_id'],
        'episode' => ['table' => 'episode_download_links', 'fk' => 'episode_id'],
    ];

    public static function validType(string $t): bool
    {
        return isset(self::MAP[$t]);
    }

    public function forParent(string $type, int $parentId): array
    {
        ['table' => $t, 'fk' => $fk] = self::MAP[$type];
        return Database::all("SELECT * FROM $t WHERE $fk = :p ORDER BY is_active DESC, CAST(resolution AS UNSIGNED), id", ['p' => $parentId]);
    }

    /** One query for many parents (avoids N+1). @return array<int,array[]> keyed by parent id */
    public function forParents(string $type, array $parentIds): array
    {
        if (!$parentIds) { return []; }
        ['table' => $t, 'fk' => $fk] = self::MAP[$type];
        $in = implode(',', array_fill(0, count($parentIds), '?'));
        $out = [];
        foreach (Database::all("SELECT * FROM $t WHERE $fk IN ($in) ORDER BY is_active DESC, CAST(resolution AS UNSIGNED), id", array_values($parentIds)) as $r) {
            $out[(int) $r[$fk]][] = $r;
        }
        return $out;
    }

    public function find(string $type, int $id): ?array
    {
        ['table' => $t, 'fk' => $fk] = self::MAP[$type];
        return Database::one("SELECT *, $fk AS parent_id FROM $t WHERE id = :id", ['id' => $id]);
    }

    public function create(string $type, int $parentId, array $d, ?int $userId): int
    {
        ['table' => $t, 'fk' => $fk] = self::MAP[$type];
        Database::pdo()->prepare("INSERT INTO $t ($fk, url, resolution, file_size, file_format, source_name, is_active, rights_attested, added_by)
            VALUES (:p,:url,:res,:size,:fmt,:src,:act,1,:u)")
            ->execute(['p' => $parentId, 'url' => $d['url'], 'res' => $d['resolution'], 'size' => $d['file_size'], 'fmt' => $d['file_format'], 'src' => $d['source_name'], 'act' => $d['is_active'], 'u' => $userId]);
        return (int) Database::pdo()->lastInsertId();
    }

    public function update(string $type, int $id, array $d): void
    {
        $t = self::MAP[$type]['table'];
        Database::pdo()->prepare("UPDATE $t SET url=:url, resolution=:res, file_size=:size, file_format=:fmt, source_name=:src, is_active=:act, rights_attested=1 WHERE id=:id")
            ->execute(['url' => $d['url'], 'res' => $d['resolution'], 'size' => $d['file_size'], 'fmt' => $d['file_format'], 'src' => $d['source_name'], 'act' => $d['is_active'], 'id' => $id]);
    }

    public function setActive(string $type, int $id, bool $active): void
    {
        $t = self::MAP[$type]['table'];
        Database::pdo()->prepare("UPDATE $t SET is_active = :a WHERE id = :id")->execute(['a' => $active ? 1 : 0, 'id' => $id]);
    }

    public function delete(string $type, int $id): void
    {
        $t = self::MAP[$type]['table'];
        Database::pdo()->prepare("DELETE FROM $t WHERE id = :id")->execute(['id' => $id]);
    }
}

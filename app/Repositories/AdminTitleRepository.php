<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;
use App\Services\Slugger;

/** Admin-side persistence shared by movies and TV shows; the type selects a fixed table/column map. */
final class AdminTitleRepository
{
    private const COMMON = ['tmdb_id', 'slug', 'title', 'original_title', 'alt_titles', 'synopsis', 'country', 'language', 'rating', 'popularity', 'trailer_youtube_id', 'poster_path', 'backdrop_path', 'status'];
    private const CFG = [
        'movie' => [
            'table' => 'movies', 'pivot' => 'movie_genres', 'fk' => 'movie_id', 'cast' => 'movie_cast',
            'cols' => ['release_date', 'release_year', 'runtime_minutes', 'director', 'production_info'],
            'extra' => '(SELECT COUNT(*) FROM movie_download_links l WHERE l.movie_id = t.id) AS link_count,
                        (SELECT COALESCE(SUM(l.click_count),0) FROM movie_download_links l WHERE l.movie_id = t.id) AS clicks',
            'year' => 'release_year',
        ],
        'tv_show' => [
            'table' => 'tv_shows', 'pivot' => 'tv_show_genres', 'fk' => 'tv_show_id', 'cast' => 'tv_show_cast',
            'cols' => ['first_air_date', 'first_air_year', 'series_info'],
            'extra' => '(SELECT COUNT(*) FROM seasons s WHERE s.tv_show_id = t.id) AS season_count,
                        (SELECT COUNT(*) FROM episodes e JOIN seasons s ON s.id = e.season_id WHERE s.tv_show_id = t.id) AS episode_count,
                        (SELECT COALESCE(SUM(l.click_count),0) FROM episode_download_links l JOIN episodes e ON e.id = l.episode_id JOIN seasons s ON s.id = e.season_id WHERE s.tv_show_id = t.id) AS clicks',
            'year' => 'first_air_year',
        ],
    ];

    private array $c;

    public function __construct(private string $type = 'movie')
    {
        $this->c = self::CFG[$type];
    }

    private function cols(): array
    {
        return array_merge(self::COMMON, $this->c['cols']);
    }

    public function paginate(string $q, string $status, int $page, int $per = 20): array
    {
        $t = $this->c['table'];
        $w = ['1=1'];
        $p = [];
        if ($q !== '') { $w[] = '(t.title LIKE :q OR t.original_title LIKE :q2)'; $p['q'] = $p['q2'] = '%' . addcslashes($q, '%_\\') . '%'; }
        if (in_array($status, ['draft', 'published', 'archived'], true)) { $w[] = 't.status = :st'; $p['st'] = $status; }
        $where = implode(' AND ', $w);
        $total = (int) Database::one("SELECT COUNT(*) AS n FROM $t t WHERE $where", $p)['n'];
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, $page), $pages);
        $items = Database::all(
            "SELECT t.id, t.title, t.slug, t.{$this->c['year']} AS year, t.rating, t.status, t.updated_at, {$this->c['extra']}
             FROM $t t WHERE $where ORDER BY t.id DESC LIMIT " . (int) $per . ' OFFSET ' . (($page - 1) * $per), $p
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function find(int $id): ?array
    {
        return Database::one("SELECT * FROM {$this->c['table']} WHERE id = :id", ['id' => $id]);
    }

    public function findByTmdb(int $tmdbId): ?array
    {
        return Database::one("SELECT id, title, slug, status FROM {$this->c['table']} WHERE tmdb_id = :t", ['t' => $tmdbId]);
    }

    /** Titles that look like the same work (same title, and same year when both are known). */
    public function similar(string $title, ?int $year): array
    {
        $y = $this->c['year'];
        return Database::all("SELECT id, title, slug, $y AS year FROM {$this->c['table']} WHERE title = :t AND (:y IS NULL OR $y IS NULL OR $y = :y2) LIMIT 3", ['t' => $title, 'y' => $year, 'y2' => $year]);
    }

    /** @param int[] $tmdbIds @return array<int,int> tmdb_id => local id */
    public function importedMap(array $tmdbIds): array
    {
        if (!$tmdbIds) { return []; }
        $in = implode(',', array_fill(0, count($tmdbIds), '?'));
        return array_column(Database::all("SELECT tmdb_id, id FROM {$this->c['table']} WHERE tmdb_id IN ($in)", array_values($tmdbIds)), 'id', 'tmdb_id');
    }

    public function slugTaken(string $slug, ?int $exceptId): bool
    {
        return (bool) Database::one("SELECT id FROM {$this->c['table']} WHERE slug = :s AND id <> :id", ['s' => $slug, 'id' => $exceptId ?? 0]);
    }

    public function uniqueSlug(string $base, ?int $exceptId): string
    {
        $slug = $base;
        for ($i = 2; $this->slugTaken($slug, $exceptId); $i++) {
            $slug = substr($base, 0, 140) . '-' . $i;
        }
        return $slug;
    }

    /** Insert or update inside the caller's transaction. */
    public function save(?int $id, array $row, ?int $userId): int
    {
        $pdo = Database::pdo();
        $cols = $this->cols();
        $params = [];
        foreach ($cols as $c) { $params[$c] = $row[$c] ?? null; }
        $t = $this->c['table'];
        if ($id === null) {
            $pdo->prepare("INSERT INTO $t (" . implode(',', $cols) . ', created_by) VALUES (:' . implode(',:', $cols) . ', :created_by)')->execute($params + ['created_by' => $userId]);
            return (int) $pdo->lastInsertId();
        }
        $pdo->prepare("UPDATE $t SET " . implode(',', array_map(static fn ($c) => "$c = :$c", $cols)) . ' WHERE id = :id')->execute($params + ['id' => $id]);
        return $id;
    }

    public function delete(int $id): void
    {
        Database::pdo()->prepare("DELETE FROM {$this->c['table']} WHERE id = :id")->execute(['id' => $id]);
    }

    public function genreIds(int $id): array
    {
        return array_map('intval', array_column(Database::all("SELECT genre_id FROM {$this->c['pivot']} WHERE {$this->c['fk']} = :id", ['id' => $id]), 'genre_id'));
    }

    public function syncGenres(int $id, array $genreIds): void
    {
        $pdo = Database::pdo();
        ['pivot' => $pv, 'fk' => $fk] = $this->c;
        $pdo->prepare("DELETE FROM $pv WHERE $fk = :id")->execute(['id' => $id]);
        $ins = $pdo->prepare("INSERT INTO $pv ($fk, genre_id) VALUES (:m, :g)");
        foreach (array_unique($genreIds) as $g) { $ins->execute(['m' => $id, 'g' => $g]); }
    }

    public function castText(int $id): string
    {
        ['cast' => $ct, 'fk' => $fk] = $this->c;
        $rows = Database::all("SELECT p.name, c.character_name FROM $ct c JOIN people p ON p.id = c.person_id WHERE c.$fk = :id ORDER BY c.billing_order", ['id' => $id]);
        return implode("\n", array_map(static fn ($r) => $r['name'] . ($r['character_name'] ? ' | ' . $r['character_name'] : ''), $rows));
    }

    /** @param array<int,array{0:string,1:string}> $cast [name, character] in billing order */
    public function syncCast(int $id, array $cast): void
    {
        $pdo = Database::pdo();
        ['cast' => $ct, 'fk' => $fk] = $this->c;
        $pdo->prepare("DELETE FROM $ct WHERE $fk = :id")->execute(['id' => $id]);
        $ins = $pdo->prepare("INSERT IGNORE INTO $ct ($fk, person_id, character_name, billing_order) VALUES (:m,:p,:c,:o)");
        foreach ($cast as $i => [$name, $char]) {
            $ins->execute(['m' => $id, 'p' => $this->personId($name), 'c' => $char !== '' ? $char : null, 'o' => $i]);
        }
    }

    private function personId(string $name): int
    {
        $r = Database::one('SELECT id FROM people WHERE name = :n LIMIT 1', ['n' => $name]);
        if ($r) { return (int) $r['id']; }
        $base = Slugger::make($name);
        $slug = $base;
        for ($i = 2; Database::one('SELECT id FROM people WHERE slug = :s', ['s' => $slug]); $i++) { $slug = $base . '-' . $i; }
        Database::pdo()->prepare('INSERT INTO people (name, slug) VALUES (:n,:s)')->execute(['n' => $name, 's' => $slug]);
        return (int) Database::pdo()->lastInsertId();
    }
}

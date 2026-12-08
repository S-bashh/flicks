<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;
use App\Services\SearchQuery;

/** One repository for both movies and TV shows; the type decides table/column names (fixed map, never user input). */
final class CatalogRepository
{
    private const TITLE_STOP_WORDS = ['the', 'and', 'for', 'from', 'with', 'into', 'onto', 'part', 'season'];
    private const CFG = [
        'movie'   => ['table' => 'movies',   'pivot' => 'movie_genres',   'fk' => 'movie_id',   'year' => 'release_year',   'date' => 'release_date',   'cast' => 'movie_cast',   'route' => 'movies'],
        'tv_show' => ['table' => 'tv_shows', 'pivot' => 'tv_show_genres', 'fk' => 'tv_show_id', 'year' => 'first_air_year', 'date' => 'first_air_date', 'cast' => 'tv_show_cast', 'route' => 'tv-shows'],
    ];
    public const SORTS = ['popularity' => 'Popular', 'rating' => 'Top rated', 'release' => 'Newest release', 'added' => 'Recently added'];

    private array $c;

    public function __construct(string $type)
    {
        $this->c = self::CFG[$type];
    }

    public static function filtersFrom(array $q): array
    {
        $f = [];
        $s = static fn ($k) => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        if (($v = SearchQuery::clean($s('q'))) !== '') { $f['q'] = $v; }
        if (preg_match('/^[a-z0-9-]{1,80}$/', $s('genre'))) { $f['genre'] = $s('genre'); }
        if (ctype_digit($s('year')) && (int) $s('year') >= 1900 && (int) $s('year') <= 2100) { $f['year'] = (int) $s('year'); }
        if ($s('country') !== '' && strlen($s('country')) <= 80) { $f['country'] = $s('country'); }
        if (is_numeric($s('min_rating')) && (float) $s('min_rating') > 0 && (float) $s('min_rating') <= 10) { $f['min_rating'] = (float) $s('min_rating'); }
        $f['sort'] = array_key_exists($s('sort'), self::SORTS) ? $s('sort') : 'popularity';
        return $f;
    }

    private function where(array $f): array
    {
        $c = $this->c;
        $joins = '';
        $w = ["t.status = 'published'"];
        $p = [];
        if (isset($f['genre'])) {
            $joins .= " JOIN {$c['pivot']} pg ON pg.{$c['fk']} = t.id JOIN genres g ON g.id = pg.genre_id AND g.slug = :genre";
            $p['genre'] = $f['genre'];
        }
        if (isset($f['year']))       { $w[] = "t.{$c['year']} = :year"; $p['year'] = $f['year']; }
        if (isset($f['country']))    { $w[] = 't.country = :country'; $p['country'] = $f['country']; }
        if (isset($f['min_rating'])) { $w[] = 't.rating >= :minr'; $p['minr'] = $f['min_rating']; }
        if (isset($f['q'])) {
            [$sql, $params] = SearchQuery::clause($f['q']);
            $w[] = $sql;
            $p += $params;
        }
        return [$joins, implode(' AND ', $w), $p];
    }

    private function order(string $sort): string
    {
        return match ($sort) {
            'rating'  => 't.rating DESC, t.id DESC',
            'release' => "t.{$this->c['date']} DESC, t.id DESC",
            'added'   => 't.created_at DESC, t.id DESC',
            default   => 't.popularity DESC, t.id DESC',
        };
    }

    private function select(): string
    {
        return "t.id, t.slug, t.title, t.{$this->c['year']} AS release_year, t.rating, t.poster_path";
    }

    public function paginate(array $f, int $page, int $per = 24): array
    {
        [$joins, $where, $p] = $this->where($f);
        $t = $this->c['table'];
        $total = (int) (Database::one("SELECT COUNT(*) AS n FROM $t t $joins WHERE $where", $p)['n'] ?? 0);
        $pages = max(1, (int) ceil($total / $per));
        $page = min(max(1, $page), $pages);
        $items = Database::all(
            'SELECT ' . $this->select() . " FROM $t t $joins WHERE $where ORDER BY " . $this->order($f['sort'] ?? 'popularity')
            . ' LIMIT ' . (int) $per . ' OFFSET ' . (($page - 1) * (int) $per),
            $p
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function top(string $sort, int $limit = 12): array
    {
        return $this->paginate(['sort' => $sort], 1, $limit)['items'];
    }

    public function route(): string
    {
        return $this->c['route'];
    }

    public function findBySlug(string $slug): ?array
    {
        return Database::one("SELECT * FROM {$this->c['table']} WHERE slug = :s AND status = 'published'", ['s' => $slug]);
    }

    public function genres(int $id): array
    {
        return Database::all(
            "SELECT g.name, g.slug FROM genres g JOIN {$this->c['pivot']} pg ON pg.genre_id = g.id WHERE pg.{$this->c['fk']} = :id ORDER BY g.name",
            ['id' => $id]
        );
    }

    public function cast(int $id): array
    {
        return Database::all(
            "SELECT p.name, c.character_name FROM {$this->c['cast']} c JOIN people p ON p.id = c.person_id
             WHERE c.{$this->c['fk']} = :id ORDER BY c.billing_order LIMIT 20",
            ['id' => $id]
        );
    }

    public function related(int $id, string $title, int $limit = 12): array
    {
        $c = $this->c;
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($title), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_values(array_unique(array_filter(
            $words,
            static fn (string $word): bool => mb_strlen($word) >= 3 && !in_array($word, self::TITLE_STOP_WORDS, true)
        )));
        $nameConditions = [];
        $params = ['source_id' => $id, 'current_id' => $id];
        foreach ($words as $index => $word) {
            $key = 'name_' . $index;
            $nameConditions[] = "LOWER(t.title) LIKE :$key";
            $params[$key] = '%' . $word . '%';
        }
        $nameMatch = $nameConditions ? implode(' OR ', $nameConditions) : '0';
        return Database::all(
            'SELECT ' . $this->select() . ",
                    COUNT(DISTINCT source_genres.genre_id) AS shared_genres,
                    CASE WHEN ($nameMatch) THEN 1 ELSE 0 END AS name_match
             FROM {$c['table']} t
             LEFT JOIN {$c['pivot']} candidate_genres ON candidate_genres.{$c['fk']} = t.id
             LEFT JOIN {$c['pivot']} source_genres ON source_genres.genre_id = candidate_genres.genre_id AND source_genres.{$c['fk']} = :source_id
             WHERE t.id <> :current_id AND t.status = 'published'
             GROUP BY t.id
             HAVING shared_genres > 0 OR name_match = 1
             ORDER BY shared_genres DESC, name_match DESC, t.popularity DESC, t.id DESC
             LIMIT " . max(1, $limit),
            $params
        );
    }
}

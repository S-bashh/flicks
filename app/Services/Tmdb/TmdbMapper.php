<?php
declare(strict_types=1);
namespace App\Services\Tmdb;

/** Turns TMDB JSON into the admin form's field names. Pure functions: no I/O. */
final class TmdbMapper
{
    /** TMDB genre name => local genre names it should map to. Unlisted names match by their own name/slug. */
    private const GENRE_ALIASES = [
        'sci-fi & fantasy' => ['Science Fiction', 'Fantasy'],
        'action & adventure' => ['Action', 'Adventure'],
        'science fiction' => ['Science Fiction'],
    ];

    /** @return array{0:int[],1:string[]} matched local genre ids, unmatched TMDB names */
    public static function genres(array $tmdbGenres, array $local): array
    {
        $byName = [];
        foreach ($local as $g) { $byName[strtolower($g['name'])] = (int) $g['id']; $byName[strtolower($g['slug'])] = (int) $g['id']; }
        $ids = [];
        $unmatched = [];
        foreach ($tmdbGenres as $g) {
            $name = trim((string) ($g['name'] ?? ''));
            if ($name === '') { continue; }
            $targets = self::GENRE_ALIASES[strtolower($name)] ?? [$name];
            $hit = false;
            foreach ($targets as $t) {
                if (isset($byName[strtolower($t)])) { $ids[] = $byName[strtolower($t)]; $hit = true; }
            }
            if (!$hit) { $unmatched[] = $name; }
        }
        return [array_values(array_unique($ids)), $unmatched];
    }

    private static function date(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : null;
    }

    private static function path(mixed $v): ?string
    {
        return is_string($v) && preg_match('#^/[A-Za-z0-9._-]{3,100}\.(jpg|jpeg|png|webp)$#', $v) ? $v : null;
    }

    private static function clean(mixed $v, int $max): string
    {
        return str_cut(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $v)), $max);
    }

    private static function cast(array $d): string
    {
        $cast = $d['credits']['cast'] ?? [];
        usort($cast, static fn ($a, $b) => ($a['order'] ?? 999) <=> ($b['order'] ?? 999));
        $lines = [];
        foreach (array_slice($cast, 0, 10) as $c) {
            $name = self::clean($c['name'] ?? '', 160);
            if ($name === '') { continue; }
            $char = self::clean(str_replace('|', '/', (string) ($c['character'] ?? '')), 160);
            $lines[] = $name . ($char !== '' ? ' | ' . $char : '');
        }
        return implode("\n", $lines);
    }

    private static function trailer(array $d): string
    {
        $best = null;
        foreach ($d['videos']['results'] ?? [] as $v) {
            if (($v['site'] ?? '') !== 'YouTube' || !preg_match('/^[A-Za-z0-9_-]{11}$/', (string) ($v['key'] ?? ''))) { continue; }
            $score = (($v['type'] ?? '') === 'Trailer' ? 2 : 0) + (!empty($v['official']) ? 1 : 0);
            if ($best === null || $score > $best[0]) { $best = [$score, $v['key']]; }
        }
        return $best ? $best[1] : '';
    }

    private static function language(array $d): ?string
    {
        $orig = $d['original_language'] ?? null;
        foreach ($d['spoken_languages'] ?? [] as $l) {
            if (($l['iso_639_1'] ?? null) === $orig && !empty($l['english_name'])) { return self::clean($l['english_name'], 40); }
        }
        return !empty($d['spoken_languages'][0]['english_name']) ? self::clean($d['spoken_languages'][0]['english_name'], 40) : null;
    }

    private static function common(array $d, string $titleKey, string $origKey, array $localGenres): array
    {
        [$ids, $unmatched] = self::genres($d['genres'] ?? [], $localGenres);
        $title = self::clean($d[$titleKey] ?? '', 255);
        $orig = self::clean($d[$origKey] ?? '', 255);
        return [[
            'title' => $title, 'original_title' => $orig !== $title ? $orig : '', 'synopsis' => self::clean($d['overview'] ?? '', 5000),
            'country' => !empty($d['production_countries'][0]['name']) ? self::clean($d['production_countries'][0]['name'], 80) : (!empty($d['origin_country'][0]) ? self::clean($d['origin_country'][0], 80) : null),
            'language' => self::language($d),
            'rating' => round(max(0, min(10, (float) ($d['vote_average'] ?? 0))), 1), 'popularity' => round(max(0, min(100000, (float) ($d['popularity'] ?? 0))), 3),
            'trailer' => self::trailer($d), 'poster_path' => self::path($d['poster_path'] ?? null), 'backdrop_path' => self::path($d['backdrop_path'] ?? null),
            'cast_text' => self::cast($d), 'genre_ids' => $ids, 'status' => 'published',
        ], $unmatched];
    }

    /** @return array{0:array,1:string[]} form values, unmatched genre names */
    public static function movie(array $d, array $localGenres): array
    {
        [$f, $un] = self::common($d, 'title', 'original_title', $localGenres);
        $date = self::date($d['release_date'] ?? null);
        $crew = array_values(array_filter($d['credits']['crew'] ?? [], static fn ($c) => ($c['job'] ?? '') === 'Director'));
        $companies = array_map(static fn ($c) => self::clean($c['name'] ?? '', 80), $d['production_companies'] ?? []);
        $rt = (int) ($d['runtime'] ?? 0);
        return [$f + [
            'release_date' => $date, 'release_year' => $date ? (int) substr($date, 0, 4) : null, 'runtime_minutes' => $rt >= 1 && $rt <= 1000 ? $rt : null,
            'director' => $crew ? self::clean($crew[0]['name'] ?? '', 160) : null,
            'production_info' => $companies ? str_cut(implode(', ', array_filter($companies)), 500) : null,
        ], $un];
    }

    public static function tv(array $d, array $localGenres): array
    {
        [$f, $un] = self::common($d, 'name', 'original_name', $localGenres);
        $date = self::date($d['first_air_date'] ?? null);
        $parts = [];
        if (!empty($d['status'])) { $parts[] = 'Status: ' . self::clean($d['status'], 40); }
        $nets = array_slice(array_filter(array_map(static fn ($n) => self::clean($n['name'] ?? '', 60), $d['networks'] ?? [])), 0, 3);
        if ($nets) { $parts[] = 'Network: ' . implode(', ', $nets); }
        if (!empty($d['number_of_seasons'])) { $parts[] = (int) $d['number_of_seasons'] . ' seasons, ' . (int) ($d['number_of_episodes'] ?? 0) . ' episodes'; }
        $by = array_slice(array_filter(array_map(static fn ($n) => self::clean($n['name'] ?? '', 60), $d['created_by'] ?? [])), 0, 3);
        if ($by) { $parts[] = 'Created by ' . implode(', ', $by); }
        return [$f + ['first_air_date' => $date, 'first_air_year' => $date ? (int) substr($date, 0, 4) : null, 'series_info' => $parts ? str_cut(implode(' · ', $parts), 500) : null], $un];
    }

    /** @return array<int,array{number:int,name:?string,episodes:int}> season summary for the review panel */
    public static function seasonSummary(array $d): array
    {
        $out = [];
        foreach (array_slice($d['seasons'] ?? [], 0, 60) as $s) {
            $n = $s['season_number'] ?? null;
            if (!is_int($n) || $n < 1 || $n > 200) { continue; }
            $out[] = ['number' => $n, 'name' => self::clean($s['name'] ?? '', 160) ?: null, 'episodes' => max(0, (int) ($s['episode_count'] ?? 0))];
        }
        return $out;
    }

    /** One season's episodes, sanitised for insertion. */
    public static function episodes(array $season): array
    {
        $out = [];
        foreach (array_slice($season['episodes'] ?? [], 0, 500) as $e) {
            $n = $e['episode_number'] ?? null;
            if (!is_int($n) || $n < 1 || $n > 9999) { continue; }
            $rt = (int) ($e['runtime'] ?? 0);
            $out[$n] = [
                'episode_number' => $n, 'title' => self::clean($e['name'] ?? '', 255) ?: 'Episode ' . $n, 'overview' => self::clean($e['overview'] ?? '', 3000) ?: null,
                'air_date' => self::date($e['air_date'] ?? null), 'runtime_minutes' => $rt >= 1 && $rt <= 1000 ? $rt : null,
            ];
        }
        return array_values($out);
    }
}

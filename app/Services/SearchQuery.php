<?php
declare(strict_types=1);
namespace App\Services;

/** Builds a parameterised title-search clause: FULLTEXT for real words, an indexed prefix LIKE for very short input. */
final class SearchQuery
{
    /** Words of 3+ letters that InnoDB's default stop-word list drops (a required stop-word would match nothing), plus a few very common ones. */
    private const STOP = ['the','and','for','are','but','not','you','all','can','was','with','that','this','from','about','com','how','what','when','where','who','will','und','www'];

    public static function clean(string $q): string
    {
        $q = trim(preg_replace('/\s+/u', ' ', $q) ?? '');
        return mb_substr_safe($q, 100);
    }

    /** @return array{0:string,1:array} SQL fragment (alias t) and named params */
    public static function clause(string $q): array
    {
        $q = self::clean($q);
        $words = preg_split('/\s+/u', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $q) ?? '', -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = [];
        foreach ($words as $w) {
            if (strlen($w) >= 3 && !in_array(strtolower($w), self::STOP, true)) {
                $terms[] = '+' . $w . '*';
            }
        }
        if ($terms) {
            // real words: the FULLTEXT index does the work (fast, and also finds words anywhere in alternative titles)
            return ['MATCH(t.title, t.original_title, t.alt_titles) AGAINST (:ft IN BOOLEAN MODE)', ['ft' => implode(' ', $terms)]];
        }
        // very short or stop-word-only input: indexed prefix match on the title
        return ['t.title LIKE :lk1', ['lk1' => addcslashes($q, '%_\\') . '%']];
    }
}

function mb_substr_safe(string $s, int $len): string
{
    return preg_match('/^.{0,' . $len . '}/su', $s, $m) ? $m[0] : substr($s, 0, $len);
}

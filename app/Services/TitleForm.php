<?php
declare(strict_types=1);
namespace App\Services;

/** Form pieces shared by the movie and TV show admin forms. */
final class TitleForm
{
    /** Resolves one image field: new upload, removal, TMDB path / https URL, or keep the current value. */
    public static function image(string $kind, ?string $current, array $p, array $files, array &$errors, array &$created): ?string
    {
        $f = $files[$kind] ?? null;
        if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try { return $created[] = ImageUploader::store($f, $kind); }
            catch (\RuntimeException $e) { $errors[] = ucfirst($kind) . ': ' . $e->getMessage(); return $current; }
        }
        if (!empty($p['remove_' . $kind])) { return null; }
        $text = trim((string) ($p[$kind . '_path'] ?? ''));
        if ($text === '' || $text === $current) { return $current; }
        if (preg_match('#^/[A-Za-z0-9._-]{3,100}\.(jpg|jpeg|png|webp)$#', $text) || (UrlValidator::safeExternal($text) !== null && str_starts_with(strtolower($text), 'https://') && strlen($text) <= 255)) {
            return $text;
        }
        $errors[] = ucfirst($kind) . ': use an upload, a TMDB path like /abc123.jpg, or an https:// image URL.';
        return $current;
    }

    /** @return array<int,array{0:string,1:string}> */
    public static function cast(string $text, array &$errors): array
    {
        $cast = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') { continue; }
            [$name, $char] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($name === '' || str_len($name) > 160 || str_len($char) > 160) { $errors[] = 'Each cast line must be “Name | Character” (max 160 characters each).'; break; }
            $cast[] = [$name, $char];
        }
        if (count($cast) > 40) { $errors[] = 'At most 40 cast members can be listed.'; }
        return $cast;
    }

    public static function date(string $v, array &$errors, string $label): ?string
    {
        $v = trim($v);
        if ($v === '') { return null; }
        $d = \DateTime::createFromFormat('Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v || (int) $d->format('Y') < 1880 || (int) $d->format('Y') > 2100) { $errors[] = "Enter a valid $label."; return null; }
        return $v;
    }
}

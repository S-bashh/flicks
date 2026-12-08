<?php
declare(strict_types=1);
namespace App\Services;

final class UrlValidator
{
    /** Returns the URL if it is a plain http(s) URL with a host and no embedded credentials; otherwise null. */
    public static function safeExternal(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7F]/', $url)) {
            return null;
        }
        $p = parse_url($url);
        if ($p === false) {
            return null;
        }
        $scheme = strtolower($p['scheme'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) {
            return null;
        }
        return $url;
    }

    public static function host(string $url): string
    {
        return strtolower((string) parse_url($url, PHP_URL_HOST));
    }

    /** Stricter checks applied when an administrator saves a link. Returns an error message or null. */
    public static function adminError(string $url, string $allowlist = ''): ?string
    {
        if (self::safeExternal($url) === null) {
            return 'Enter a valid http:// or https:// URL (no spaces, no embedded credentials).';
        }
        $host = trim(self::host($url), '[]');
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return 'Local addresses are not allowed.';
        }
        if (filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return 'Private or reserved IP addresses are not allowed.';
        }
        $allowed = array_filter(array_map(static fn ($d) => strtolower(trim($d)), preg_split('/[\s,]+/', $allowlist) ?: []));
        if ($allowed) {
            foreach ($allowed as $d) {
                if ($host === $d || str_ends_with($host, '.' . $d)) {
                    return null;
                }
            }
            return 'This domain is not on the approved list (' . implode(', ', $allowed) . ').';
        }
        return null;
    }
}

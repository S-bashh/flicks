<?php
declare(strict_types=1);

function env(string $key, $default = null)
{
    $v = $_ENV[$key] ?? getenv($key);
    return ($v === false || $v === null || $v === '') ? $default : $v;
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function config(string $key, $default = null)
{
    return \App\Core\Config::get($key, $default);
}

function base_url(string $path = ''): string
{
    return config('app.url', '') . '/' . ltrim($path, '/');
}

function safe_return_to(?string $candidate): ?string
{
    if ($candidate === null || $candidate === '' || strlen($candidate) > 2048
        || $candidate[0] !== '/' || str_starts_with($candidate, '//')
        || str_contains($candidate, '\\') || preg_match('/[\x00-\x1F\x7F]/', $candidate)
        || preg_match('/%(?![0-9A-Fa-f]{2})/', $candidate)) {
        return null;
    }

    $parts = parse_url($candidate);
    if (!is_array($parts) || isset($parts['scheme']) || isset($parts['host'])
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || isset($parts['fragment'])) {
        return null;
    }

    $path = $parts['path'] ?? '';
    if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')
        || preg_match('/[^A-Za-z0-9._~!$&\'()*+,;=:@%\/-]/', $path)) {
        return null;
    }

    $normalPath = strtolower(rawurldecode($path));
    if (in_array($normalPath, ['/login', '/login/'], true)
        || str_starts_with($normalPath, '/oauth/')) {
        return null;
    }

    $query = $parts['query'] ?? null;
    if ($query !== null && preg_match('/[^A-Za-z0-9._~!$&\'()*+,;=:@%\/?\[\]-]/', $query)) {
        return null;
    }

    return $path . ($query !== null ? '?' . $query : '');
}

function current_return_to(): string
{
    $path = (new \App\Core\Request())->path();
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    return safe_return_to($path . ($query !== '' ? '?' . $query : '')) ?? $path;
}

function login_url(?string $returnTo = null): string
{
    $returnTo = safe_return_to($returnTo ?? current_return_to()) ?? '/';
    return base_url('login?return_to=' . rawurlencode($returnTo));
}

/** Absolute URL for canonical links, OG tags and sitemaps. Set APP_URL in production; the Host header is only a dev fallback. */
function site_url(string $path = ''): string
{
    $base = (string) config('app.url', '');
    if ($base === '' || !preg_match('#^https?://#', $base)) {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', $host) ? $host : 'localhost';
        $base = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $host . $base;
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/** Asset URL with a cache-busting version; uses *.min.css / *.min.js in production when they exist. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $dir = dirname(__DIR__, 2) . '/public/assets/';
    if (config('app.env') === 'production') {
        $min = preg_replace('/\.(css|js)$/', '.min.$1', $path);
        if ($min !== $path && is_file($dir . $min)) { $path = $min; }
    }
    $v = is_file($dir . $path) ? '?v=' . filemtime($dir . $path) : '';
    return base_url('assets/' . $path) . $v;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\App\Core\Csrf::token()) . '">';
}

/** Poster/backdrop URL. Convention: "uploads/x.webp" = local upload, "/x.jpg" = TMDB path, "http(s)://" = absolute. */
function image_url(?string $path, string $size = 'w342'): ?string
{
    if ($path === null || $path === '') {
        return null;
    }
    if (preg_match('#^https://#i', $path)) {
        return $path;
    }
    if (str_starts_with($path, 'uploads/')) {
        return base_url($path);
    }
    if ($path[0] === '/') {
        return 'https://image.tmdb.org/t/p/' . $size . $path;
    }
    return null;
}

function nav_active(string $prefix): string
{
    $p = (new \App\Core\Request())->path();
    $on = $prefix === '/' ? $p === '/' : str_starts_with($p, $prefix);
    return $on ? ' aria-current="page"' : '';
}

function format_runtime(?int $m): string
{
    if (!$m) {
        return '';
    }
    return intdiv($m, 60) . 'h ' . ($m % 60) . 'm';
}

function youtube_id(?string $id): ?string
{
    return ($id !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) ? $id : null;
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : base_url($path)), true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    \App\Core\Session::flash($type, $message);
}

function ip_bin(): string
{
    $b = @inet_pton($_SERVER['REMOTE_ADDR'] ?? '');
    return $b === false ? "\0\0\0\0" : $b;
}

function str_cut(string $s, int $max): string
{
    return preg_match('/^.{0,' . $max . '}/su', $s, $m) ? $m[0] : substr($s, 0, $max);
}

function str_len(string $s): int
{
    return preg_match_all('/./su', $s) ?: 0;
}

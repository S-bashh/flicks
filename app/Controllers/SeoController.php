<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Cache, Request, View};
use App\Repositories\SitemapRepository;

final class SeoController
{
    private const PER_FILE = 5000;
    private const STATIC = ['', 'movies', 'tv-shows', 'about', 'contact'];

    private static function x(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function xml(string $body, string $root): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        header('X-Robots-Tag: noindex');           // sitemaps themselves should not appear in search results
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . "<$root xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n" . $body . "</$root>\n";
    }

    public function robots(Request $r): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo "User-agent: *\n";
        foreach (['/admin', '/account', '/login', '/register', '/logout', '/forgot-password', '/reset-password/', '/verify-email/', '/resend-verification', '/go/', '/search', '/watchlist/'] as $p) {
            echo 'Disallow: ' . (parse_url((string) config('app.url'), PHP_URL_PATH) ?: '') . $p . "\n";
        }
        echo "Allow: /\n\nSitemap: " . site_url('sitemap.xml') . "\n";
    }

    public function index(Request $r): void
    {
        $repo = new SitemapRepository();
        $xml = Cache::remember('sitemap:index:' . site_url(), 3600, static function () use ($repo) {
            $out = "  <sitemap><loc>" . self::x(site_url('sitemap-pages.xml')) . "</loc></sitemap>\n";
            foreach (['movies' => 'movies', 'tv' => 'tv'] as $kind => $name) {
                $files = max(1, (int) ceil($repo->count($kind) / self::PER_FILE));
                for ($i = 1; $i <= $files; $i++) {
                    $out .= "  <sitemap><loc>" . self::x(site_url("sitemap-$name-$i.xml")) . "</loc></sitemap>\n";
                }
            }
            return $out;
        });
        $this->xml($xml, 'sitemapindex');
    }

    public function part(Request $r, string $part): void
    {
        $repo = new SitemapRepository();
        if (!preg_match('/^(pages|movies-(\d{1,4})|tv-(\d{1,4}))$/', $part, $m)) { View::notFound(); return; }
        $n = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : (int) ($m[3] ?? 0);   // regex groups that did not match are '' or absent
        if ($part !== 'pages' && $n < 1) { View::notFound(); return; }
        $xml = Cache::remember('sitemap:v2:' . $part . ':' . site_url(), 3600, static function () use ($repo, $part, $n) {
            $out = '';
            $url = static fn (string $loc, ?string $mod = null) => "  <url><loc>" . self::x($loc) . '</loc>' . ($mod ? '<lastmod>' . self::x(date('Y-m-d', strtotime($mod))) . '</lastmod>' : '') . "</url>\n";
            if ($part === 'pages') {
                foreach (self::STATIC as $p) { $out .= $url(site_url($p)); }
                foreach ($repo->genreSlugs() as $g) { $out .= $url(site_url('genre/' . $g)); }
            } else {
                $kind = str_starts_with($part, 'movies') ? 'movies' : 'tv';
                foreach ($repo->slugs($kind, ($n - 1) * self::PER_FILE, self::PER_FILE) as $row) {
                    $out .= $url(site_url(($kind === 'movies' ? 'movies/' : 'tv-shows/') . $row['slug']), $row['updated_at']);
                }
            }
            return $out;
        });
        if ($xml === '' && $part !== 'pages' && $n > 1) { View::notFound(); return; }   // chunk beyond the last page
        $this->xml($xml, 'urlset');
    }
}

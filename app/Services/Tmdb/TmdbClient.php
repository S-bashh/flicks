<?php
declare(strict_types=1);
namespace App\Services\Tmdb;

use App\Repositories\MetadataCacheRepository;

/**
 * Server-side TMDB client. The API key lives in .env and is only ever sent to TMDB; it never reaches a page,
 * a log line or an exception message. Only a fixed set of read-only endpoints can be requested.
 */
final class TmdbClient
{
    private const PER_MINUTE_BUDGET = 50;
    private const PATH = '#^/(search/(movie|tv)|trending/(movie|tv)/(day|week)|movie/(popular|top_rated|now_playing|upcoming)|tv/(popular|top_rated|airing_today|on_the_air)|movie/\d{1,10}|tv/\d{1,10}(/season/\d{1,3})?)$#';
    private const MAX_BODY = 5_000_000;

    private string $base;
    private string $key;
    private string $token;

    public function __construct(private ?int $userId = null)
    {
        $c = (array) config('app.tmdb');
        $this->base = (string) ($c['base'] ?? 'https://api.themoviedb.org/3');
        $this->key = (string) ($c['key'] ?? '');
        $this->token = (string) ($c['token'] ?? '');
    }

    public static function enabled(): bool
    {
        return (bool) config('app.tmdb.enabled', false);
    }

    /** Plain http is only tolerated for a local mock/dev endpoint. */
    private function baseUrlOk(): bool
    {
        $p = parse_url($this->base);
        if (!$p || empty($p['host']) || isset($p['user']) || isset($p['pass'])) { return false; }
        return ($p['scheme'] ?? '') === 'https' || (($p['scheme'] ?? '') === 'http' && in_array($p['host'], ['localhost', '127.0.0.1', '::1'], true));
    }

    /** @return array decoded JSON */
    public function get(string $path, array $params = [], int $ttl = 3600, bool $refresh = false): array
    {
        if (!preg_match(self::PATH, $path)) {
            throw new \InvalidArgumentException('Unsupported TMDB endpoint');
        }
        if (!self::enabled()) {
            throw new TmdbException('config', 'TMDB is not configured. Add TMDB_API_KEY to your .env file, or enter the details manually.');
        }
        if (!$this->baseUrlOk()) {
            throw new TmdbException('config', 'TMDB_BASE_URL must be an https:// URL.');
        }
        ksort($params);
        $cacheKey = 'tmdb:' . hash('sha256', $path . '?' . http_build_query($params));
        if (!$refresh && ($hit = MetadataCacheRepository::get($cacheKey)) !== null) {
            return $hit;
        }
        $this->spend();
        $data = $this->fetch($path, $params);
        MetadataCacheRepository::put($cacheKey, $data, $ttl);
        return $data;
    }

    private function spend(): void
    {
        if ($this->userId !== null && MetadataCacheRepository::increment('budget:' . $this->userId . ':' . gmdate('YmdHi'), 120) > self::PER_MINUTE_BUDGET) {
            throw new TmdbException('budget', 'You are sending requests very quickly. Wait a minute and try again.', 60);
        }
    }

    private function fetch(string $path, array $params): array
    {
        $headers = ['Accept: application/json'];
        if ($this->token !== '') { $headers[] = 'Authorization: Bearer ' . $this->token; }
        elseif ($this->key !== '') { $params['api_key'] = $this->key; }
        $url = $this->base . $path . '?' . http_build_query($params);

        for ($attempt = 1; ; $attempt++) {
            [$status, $retryAfter, $body] = $this->http($url, $headers);
            if ($status === 429) {
                if ($attempt === 1 && $retryAfter <= 2) { sleep(max(1, $retryAfter)); continue; }
                throw new TmdbException('rate_limit', 'TMDB is rate limiting requests. Try again in ' . max($retryAfter, 5) . ' seconds.', $retryAfter);
            }
            if ($status >= 500 && $attempt === 1) { usleep(500000); continue; }
            break;
        }
        return match (true) {
            $status === 401 || $status === 403 => throw new TmdbException('auth', 'TMDB rejected the API credentials. Check TMDB_API_KEY in your .env file.'),
            $status === 404 => throw new TmdbException('not_found', 'TMDB has no record for that request.'),
            $status < 200 || $status >= 300 => throw new TmdbException('bad_response', "TMDB returned an unexpected error (HTTP $status). Try again shortly or enter the details manually."),
            default => $this->decode($body),
        };
    }

    private function decode(string $body): array
    {
        $d = json_decode($body, true);
        if (!is_array($d)) {
            throw new TmdbException('bad_response', 'TMDB returned an unreadable response. Try again shortly or enter the details manually.');
        }
        return $d;
    }

    /** @return array{0:int,1:int,2:string} status, Retry-After seconds, body */
    private function http(string $url, array $headers): array
    {
        $retryAfter = 0;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_HTTPHEADER => $headers, CURLOPT_USERAGENT => 'FLICKS/1.0',
                CURLOPT_HEADERFUNCTION => static function ($ch, string $h) use (&$retryAfter): int {
                    if (stripos($h, 'retry-after:') === 0) { $retryAfter = (int) trim(substr($h, 12)); }
                    return strlen($h);
                },
            ]);
            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $failed = $body === false;
            curl_close($ch);
        } else {
            $ctx = stream_context_create(['http' => ['method' => 'GET', 'header' => implode("\r\n", $headers) . "\r\nUser-Agent: FLICKS/1.0", 'timeout' => 10, 'ignore_errors' => true, 'follow_location' => 0]]);
            $body = @file_get_contents($url, false, $ctx, 0, self::MAX_BODY + 1);
            $failed = $body === false;
            $status = 0;
            foreach ($http_response_header ?? [] as $h) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) { $status = (int) $m[1]; }
                if (stripos($h, 'retry-after:') === 0) { $retryAfter = (int) trim(substr($h, 12)); }
            }
        }
        if ($failed || $status === 0) {
            throw new TmdbException('network', 'Could not reach TMDB (network error or timeout). Try again shortly, or enter the details manually.');
        }
        if (strlen((string) $body) > self::MAX_BODY) {
            throw new TmdbException('bad_response', 'TMDB returned an unexpectedly large response.');
        }
        return [$status, $retryAfter, (string) $body];
    }
}

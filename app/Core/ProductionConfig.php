<?php
declare(strict_types=1);
namespace App\Core;

final class ProductionConfig
{
    /** @return list<string> */
    public static function errors(array $app, array $server, array $extensions): array
    {
        $url = (string) ($app['url'] ?? '');
        $urlParts = parse_url($url);
        $urlHost = strtolower((string) ($urlParts['host'] ?? ''));
        $localHosts = ['localhost', '127.0.0.1', '::1'];

        if (($app['env'] ?? 'local') !== 'production') {
            $serverHosts = [];
            foreach (['SERVER_NAME', 'HTTP_HOST'] as $key) {
                $rawHost = (string) ($server[$key] ?? '');
                $serverHost = strtolower((string) parse_url('http://' . $rawHost, PHP_URL_HOST));
                if ($serverHost !== '') {
                    $serverHosts[] = $serverHost;
                }
            }
            if (!in_array($urlHost, $localHosts, true)
                || array_diff($serverHosts, $localHosts) !== []) {
                return ['APP_ENV must be production when serving a public host.'];
            }
            return [];
        }

        $errors = [];
        if (strtolower((string) ($urlParts['scheme'] ?? '')) !== 'https'
            || $urlHost === ''
            || in_array($urlHost, $localHosts, true)
            || isset($urlParts['user']) || isset($urlParts['pass'])) {
            $errors[] = 'APP_URL must be a public HTTPS URL without embedded credentials.';
        }
        if (!empty($app['debug'])) {
            $errors[] = 'APP_DEBUG must be false.';
        }
        $key = (string) ($app['key'] ?? '');
        if (strlen($key) < 64 || stripos($key, 'change-me') !== false) {
            $errors[] = 'APP_KEY must be at least 64 characters of generated random data.';
        }
        if (empty($app['session_secure'])) {
            $errors[] = 'SESSION_SECURE must be true.';
        }

        $db = (array) ($app['db'] ?? []);
        foreach (['host', 'name', 'user', 'pass'] as $field) {
            if (trim((string) ($db[$field] ?? '')) === '') {
                $errors[] = 'DB_HOST, DB_NAME, DB_USER and DB_PASS must all be configured.';
                break;
            }
        }
        if (strtolower((string) ($db['user'] ?? '')) === 'root') {
            $errors[] = 'DB_USER must not be root.';
        }

        $loadedExtensions = array_map('strtolower', $extensions);
        foreach (['pdo_mysql', 'gd', 'fileinfo'] as $extension) {
            if (!in_array($extension, $loadedExtensions, true)) {
                $errors[] = "The required PHP extension $extension is not enabled.";
            }
        }
        return $errors;
    }

    public static function assertValid(): void
    {
        $errors = self::errors(
            (array) config('app'),
            $_SERVER,
            get_loaded_extensions()
        );
        if ($errors !== []) {
            throw new \RuntimeException('Invalid deployment configuration: ' . implode(' ', $errors));
        }
    }
}

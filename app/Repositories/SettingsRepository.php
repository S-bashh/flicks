<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\{Cache, Database};

final class SettingsRepository
{
    /** Settings an administrator may change (key => default). Anything else is ignored. */
    public const KEYS = [
        'site_tagline' => 'Discover movies and series worth your time.',
        'contact_email' => '',
        'allow_registration' => '1',
        'search_history_enabled' => '1',
        'link_domain_allowlist' => '',
    ];

    public static function all(): array
    {
        return Cache::remember('settings:all', 300, static fn () => array_column(Database::all('SELECT setting_key, setting_value FROM website_settings'), 'setting_value', 'setting_key'));
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = self::all();
        return array_key_exists($key, $all) && $all[$key] !== null ? (string) $all[$key] : ($default ?? (self::KEYS[$key] ?? null));
    }

    public static function set(string $key, string $value): void
    {
        if (!array_key_exists($key, self::KEYS)) {
            throw new \InvalidArgumentException('Unknown setting');
        }
        Database::pdo()->prepare('INSERT INTO website_settings (setting_key, setting_value) VALUES (:k,:v) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')->execute(['k' => $key, 'v' => $value]);
    }
}

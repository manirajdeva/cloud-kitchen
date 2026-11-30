<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;

/**
 * Business settings stored in `site_settings`, falling back to config/app.php defaults.
 * Loaded once per request.
 */
final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            $values = Config::get('app.defaults', []);
            try {
                foreach (Database::fetchAll('SELECT setting_key, setting_value FROM site_settings') as $row) {
                    $values[$row['setting_key']] = (string) $row['setting_value'];
                }
            } catch (\Throwable $e) {
                // DB not installed yet — keep defaults so error pages can still render.
                Logger::error('Settings load failed', ['error' => $e->getMessage()]);
            }
            self::$cache = $values;
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        return (string) (self::all()[$key] ?? $default);
    }

    public static function bool(string $key): bool
    {
        return in_array(self::get($key), ['1', 'true', 'on', 'yes'], true);
    }

    /** Persist (upsert) settings and clear the cache. Caller is responsible for authorization. */
    public static function save(array $pairs): void
    {
        Database::transaction(function () use ($pairs) {
            foreach ($pairs as $key => $value) {
                Database::query(
                    'INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v)
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                    ['k' => $key, 'v' => (string) $value]
                );
            }
        });
        self::$cache = null;
    }
}

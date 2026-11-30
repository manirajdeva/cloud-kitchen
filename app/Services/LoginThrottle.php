<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Throttles login (and other sensitive) attempts per identifier + IP.
 * 5 failures within 15 minutes → locked for the rest of that window.
 */
final class LoginThrottle
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_MINUTES = 15;

    public static function tooManyAttempts(string $scope, string $identifier, string $ip): bool
    {
        $count = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts
             WHERE scope = :s AND (identifier = :i OR ip_address = :ip) AND successful = 0
               AND attempted_at > (NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)',
            ['s' => $scope, 'i' => mb_strtolower($identifier), 'ip' => $ip]
        );
        // IP-wide limit is more generous to avoid locking out shared networks.
        return $count >= self::MAX_ATTEMPTS * 3
            || (int) Database::value(
                'SELECT COUNT(*) FROM login_attempts
                 WHERE scope = :s AND identifier = :i AND successful = 0
                   AND attempted_at > (NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)',
                ['s' => $scope, 'i' => mb_strtolower($identifier)]
            ) >= self::MAX_ATTEMPTS;
    }

    public static function record(string $scope, string $identifier, string $ip, bool $success): void
    {
        Database::insert('login_attempts', [
            'scope'      => $scope,
            'identifier' => mb_strtolower(mb_substr($identifier, 0, 190)),
            'ip_address' => $ip,
            'successful' => $success ? 1 : 0,
        ]);
        if ($success) {
            Database::query(
                'DELETE FROM login_attempts WHERE scope = :s AND identifier = :i AND successful = 0',
                ['s' => $scope, 'i' => mb_strtolower($identifier)]
            );
        }
    }
}

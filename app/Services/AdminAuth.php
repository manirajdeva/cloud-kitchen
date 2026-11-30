<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;

/** Admin authentication, kept fully separate from customer sessions. */
final class AdminAuth
{
    public const ROLES = ['staff' => 1, 'manager' => 2, 'super_admin' => 3];

    private static ?array $admin = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = Session::get('admin_id');
            if ($id) {
                self::$admin = Database::fetch(
                    "SELECT id, name, email, role, status FROM admin_users WHERE id = :id AND status = 'active'",
                    ['id' => (int) $id]
                );
                if (self::$admin === null) {
                    Session::forget('admin_id');
                }
            }
        }
        return self::$admin;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function hasRole(string $minimum): bool
    {
        $role = self::user()['role'] ?? null;
        return $role !== null && (self::ROLES[$role] ?? 0) >= (self::ROLES[$minimum] ?? PHP_INT_MAX);
    }

    public static function attempt(string $email, string $password, string $ip): array
    {
        $email = mb_strtolower(trim($email));
        if (LoginThrottle::tooManyAttempts('admin', $email, $ip)) {
            return ['ok' => false, 'message' => 'Too many failed attempts. Please wait 15 minutes.'];
        }
        $admin = Database::fetch('SELECT * FROM admin_users WHERE email = :e', ['e' => $email]);
        $hash = $admin['password_hash'] ?? '$2y$10$CA76fFCPRfRScex9JpMh0OFKhT/dPkZbWP5lAVPjQrmfavxlVPfVW';
        $valid = password_verify($password, $hash) && $admin !== null && $admin['status'] === 'active';

        if (!$valid) {
            LoginThrottle::record('admin', $email, $ip, false);
            Audit::log('admin.login_failed', null, 'admin_users', null, ['email' => $email, 'ip' => $ip]);
            return ['ok' => false, 'message' => 'Invalid credentials.'];
        }
        LoginThrottle::record('admin', $email, $ip, true);

        Session::regenerate();
        Session::put('admin_id', (int) $admin['id']);
        Database::update('admin_users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $admin['id']]);
        self::$loaded = false;
        Audit::log('admin.login', (int) $admin['id'], 'admin_users', (int) $admin['id'], ['ip' => $ip]);
        return ['ok' => true];
    }

    public static function logout(): void
    {
        if ($id = self::id()) {
            Audit::log('admin.logout', $id, 'admin_users', $id);
        }
        Session::forget('admin_id');
        Session::regenerate();
        self::$admin = null;
        self::$loaded = true;
    }
}

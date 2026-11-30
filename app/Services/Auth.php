<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;

/** Customer authentication (session based). */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = Session::get('user_id');
            if ($id) {
                self::$user = Database::fetch(
                    "SELECT id, name, email, phone, status, created_at FROM users WHERE id = :id AND status = 'active'",
                    ['id' => (int) $id]
                );
                if (self::$user === null) {
                    Session::forget('user_id'); // account disabled or deleted
                }
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * @return array{ok:bool, message?:string, user?:array}
     */
    public static function attempt(string $email, string $password, string $ip): array
    {
        $email = mb_strtolower(trim($email));
        if (LoginThrottle::tooManyAttempts('customer', $email, $ip)) {
            return ['ok' => false, 'message' => 'Too many failed attempts. Please wait 15 minutes and try again.'];
        }
        $user = Database::fetch('SELECT * FROM users WHERE email = :e', ['e' => $email]);

        // Always run password_verify to keep timing similar whether or not the user exists.
        $hash = $user['password_hash'] ?? '$2y$10$CA76fFCPRfRScex9JpMh0OFKhT/dPkZbWP5lAVPjQrmfavxlVPfVW';
        $valid = password_verify($password, $hash) && $user !== null;

        if (!$valid || $user['status'] !== 'active') {
            LoginThrottle::record('customer', $email, $ip, false);
            return ['ok' => false, 'message' => $valid ? 'This account has been disabled. Please contact support.' : 'Incorrect email or password.'];
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Database::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => $user['id']]);
        }
        LoginThrottle::record('customer', $email, $ip, true);
        self::login((int) $user['id']);
        return ['ok' => true, 'user' => $user];
    }

    public static function login(int $userId): void
    {
        $guestCartToken = Session::get('cart_token');
        Session::regenerate();
        Session::put('user_id', $userId);
        if ($guestCartToken) {
            Session::put('cart_token', $guestCartToken); // CartService merges it on next load
        }
        Database::update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $userId]);
        self::$loaded = false;
    }

    public static function logout(): void
    {
        Session::forget('user_id');
        Session::forget('cart_token');
        Session::regenerate();
        self::$user = null;
        self::$loaded = true;
    }
}

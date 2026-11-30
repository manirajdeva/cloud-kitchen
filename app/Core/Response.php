<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $to, int $status = 302): never
    {
        // Only allow local redirects (prevents open-redirect abuse).
        if (!str_starts_with($to, 'http')) {
            $to = url($to);
        } elseif (!str_starts_with($to, Config::get('app.url'))) {
            $to = url('/');
        }
        header('Location: ' . $to, true, $status);
        exit;
    }

    public static function back(string $fallback = '/'): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $base = Config::get('app.url');
        self::redirect($ref !== '' && str_starts_with($ref, $base) ? $ref : $fallback);
    }

    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function noCache(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    public static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
        header(
            "Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' https://cdn.jsdelivr.net https://checkout.razorpay.com; "
            . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; "
            . "img-src 'self' data: https:; "
            . "frame-src https://api.razorpay.com https://checkout.razorpay.com; "
            . "connect-src 'self' https://api.razorpay.com https://lumberjack.razorpay.com; "
            . "form-action 'self'; base-uri 'self'; object-src 'none'"
        );
        if (($_SERVER['HTTPS'] ?? '') === 'on' && Config::get('app.env') === 'production') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}

<?php
declare(strict_types=1);

namespace App\Core;

/**
 * File logger writing to storage/logs (outside the web root).
 * Redacts anything that looks like a secret before writing.
 */
final class Logger
{
    private const LEVELS = ['debug' => 0, 'info' => 1, 'warning' => 2, 'error' => 3];
    private const REDACT_KEYS = '/(password|passwd|secret|token|key_secret|api_key|signature|authorization|cvv|card)/i';

    public static function debug(string $m, array $c = []): void   { self::write('debug', $m, $c); }
    public static function info(string $m, array $c = []): void    { self::write('info', $m, $c); }
    public static function warning(string $m, array $c = []): void { self::write('warning', $m, $c); }
    public static function error(string $m, array $c = []): void   { self::write('error', $m, $c); }

    public static function write(string $level, string $message, array $context = []): void
    {
        $min = self::LEVELS[Config::get('app.log_level', 'info')] ?? 1;
        if ((self::LEVELS[$level] ?? 3) < $min) {
            return;
        }
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $line = sprintf(
            "[%s] %s: %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            str_replace(["\r", "\n"], ' ', $message),
            $context ? json_encode(self::redact($context), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : ''
        );
        @file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }

    private static function redact(array $data): array
    {
        foreach ($data as $k => $v) {
            if (is_string($k) && preg_match(self::REDACT_KEYS, $k)) {
                $data[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $data[$k] = self::redact($v);
            }
        }
        return $data;
    }
}

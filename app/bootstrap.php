<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\Logger;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// ---- Autoload: Composer if installed, otherwise a PSR-4 fallback for App\ ----
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
} else {
    spl_autoload_register(static function (string $class): void {
        if (str_starts_with($class, 'App\\')) {
            $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
    require_once BASE_PATH . '/app/Helpers/functions.php';
}

// ---- Environment & configuration ----
Env::load(BASE_PATH . '/.env');
Config::load(BASE_PATH . '/config');
date_default_timezone_set((string) Config::get('app.timezone', 'Asia/Kolkata'));
mb_internal_encoding('UTF-8');

// ---- Error handling: log everything, show details only when APP_DEBUG=true ----
$debug = (bool) Config::get('app.debug') && Config::get('app.env') !== 'production';
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e) use ($debug): void {
    $status = $e instanceof HttpException ? $e->status : 500;
    if ($status >= 500) {
        Logger::error(get_class($e) . ': ' . $e->getMessage(), [
            'file' => $e->getFile() . ':' . $e->getLine(),
            'uri'  => $_SERVER['REQUEST_URI'] ?? 'cli',
        ]);
    }
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, ($debug ? (string) $e : $e->getMessage()) . PHP_EOL);
        exit(1);
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    // 419 is not in Apache's status table and would go out as a 500; send an explicit status line.
    if ($status === 419) {
        header('HTTP/1.1 419 Page Expired', true, 419);
    } else {
        http_response_code($status);
    }
    $message = $e instanceof HttpException ? $e->getMessage() : '';

    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    if (str_contains($accept, 'application/json') || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
        Response::json(['ok' => false, 'message' => $message ?: 'Something went wrong.'], $status);
    }
    try {
        $view = in_array($status, [403, 404, 405, 419, 429], true) ? 'errors/' . $status : 'errors/500';
        if (!is_file(BASE_PATH . '/resources/views/' . $view . '.php')) {
            $view = 'errors/500';
        }
        View::render($view, ['message' => $message, 'debugTrace' => $debug && $status >= 500 ? (string) $e : null]);
    } catch (Throwable) {
        echo '<h1>Something went wrong</h1><p>Please try again later.</p>';
    }
});

// ---- Session & headers (web only) ----
if (PHP_SAPI !== 'cli') {
    Session::start();
    Response::securityHeaders();
}

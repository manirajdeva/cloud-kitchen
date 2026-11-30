<?php
// Router for PHP's built-in server ONLY (local development):
//   php -S localhost:8000 -t public public/dev-router.php
// Apache uses public/.htaccess instead; this file is denied there.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($file !== __DIR__ . '/' && is_file($file) && !str_ends_with($file, '.php')) {
    return false; // let the built-in server serve static assets
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';

<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Services\Settings;

/** Escape for HTML output. Use for EVERY dynamic value in views. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Absolute URL for an app path, e.g. url('/product/fresh-prawns'). */
function url(string $path = '/', array $query = []): string
{
    $base = Config::get('app.url');
    $u = $base . '/' . ltrim($path, '/');
    if ($path === '/' || $path === '') {
        $u = $base . '/';
    }
    return $query ? $u . '?' . http_build_query($query) : $u;
}

/** Path-relative URL (works regardless of APP_URL host). */
function path(string $path = '/'): string
{
    return Request::basePath() . '/' . ltrim($path, '/');
}

/** Static asset URL with cache-busting version based on file mtime. */
function asset(string $file): string
{
    $full = BASE_PATH . '/public/assets/' . ltrim($file, '/');
    $v = is_file($full) ? filemtime($full) : 0;
    return path('assets/' . ltrim($file, '/')) . ($v ? '?v=' . $v : '');
}

/** URL for an uploaded/product image path stored in DB (relative to public/). */
function image_url(?string $stored): string
{
    if (!$stored) {
        return asset('images/placeholder.svg');
    }
    return path(ltrim($stored, '/'));
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

/** Previously submitted form value (after a validation redirect). */
function old(string $key, mixed $default = ''): string
{
    $old = Session::getFlash('_old_input', []);
    return (string) ($old[$key] ?? $default);
}

/** Validation error message for a field (after redirect). */
function error_for(string $key): ?string
{
    return Session::getFlash('_errors', [])[$key] ?? null;
}

function setting(string $key, string $default = ''): string
{
    return Settings::get($key, $default);
}

/** Format money. Accepts DECIMAL strings or numbers. */
function money(string|int|float|null $amount): string
{
    $symbol = Settings::get('currency_symbol', '₹');
    $paise = to_paise($amount ?? 0);
    $neg = $paise < 0 ? '-' : '';
    $paise = abs($paise);
    $rupees = intdiv($paise, 100);
    $frac = $paise % 100;
    return $neg . $symbol . inr_group((string) $rupees) . ($frac ? '.' . str_pad((string) $frac, 2, '0', STR_PAD_LEFT) : '');
}

/** Indian digit grouping: 1234567 → 12,34,567 */
function inr_group(string $n): string
{
    if (strlen($n) <= 3) {
        return $n;
    }
    $last3 = substr($n, -3);
    $rest = substr($n, 0, -3);
    $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
    return $rest . ',' . $last3;
}

/** Convert a decimal amount to integer paise without float rounding errors. */
function to_paise(string|int|float $amount): int
{
    $s = is_float($amount) ? number_format($amount, 2, '.', '') : trim((string) $amount);
    if (!preg_match('/^(-)?(\d+)(?:\.(\d{1,}))?$/', $s, $m)) {
        return 0;
    }
    $frac = substr(str_pad($m[3] ?? '', 3, '0'), 0, 3);
    $paise = ((int) $m[2]) * 100 + intdiv((int) $frac + 5, 10); // round half up on 3rd decimal
    return $m[1] === '-' ? -$paise : $paise;
}

/** Integer paise → DECIMAL string "123.45" for storage. */
function from_paise(int $paise): string
{
    $neg = $paise < 0 ? '-' : '';
    $paise = abs($paise);
    return $neg . intdiv($paise, 100) . '.' . str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);
}

function slugify(string $text): string
{
    $text = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $text !== '' ? $text : 'item';
}

/** Mark the active nav link. */
function active_if(string $prefix): string
{
    $current = Request::capture()->path;
    $isActive = $prefix === '/' ? $current === '/' : str_starts_with($current, $prefix);
    return $isActive ? 'active' : '';
}

function flash(string $key): mixed
{
    return Session::getFlash($key);
}

/** Store validation errors + old input and redirect back. */
function back_with_errors(array $errors, array $oldInput = [], string $fallback = '/'): never
{
    unset($oldInput['password'], $oldInput['password_confirmation'], $oldInput['_token']);
    Session::flash('_errors', $errors);
    Session::flash('_old_input', $oldInput);
    \App\Core\Response::back($fallback);
}

/** Number of items in the current visitor's cart (for header badges). */
function cart_count(): int
{
    static $count = null;
    if ($count !== null) {
        return $count;
    }
    try {
        $userId = Session::get('user_id');
        $token = Session::get('cart_token');
        if ($userId) {
            $sql = 'SELECT COALESCE(SUM(ci.quantity),0) FROM carts c JOIN cart_items ci ON ci.cart_id = c.id WHERE c.user_id = :id';
            $count = (int) \App\Core\Database::value($sql, ['id' => (int) $userId]);
        } elseif ($token) {
            $sql = 'SELECT COALESCE(SUM(ci.quantity),0) FROM carts c JOIN cart_items ci ON ci.cart_id = c.id WHERE c.session_token = :t';
            $count = (int) \App\Core\Database::value($sql, ['t' => hash('sha256', (string) $token)]);
        } else {
            $count = 0;
        }
    } catch (\Throwable) {
        $count = 0;
    }
    return $count;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Human labels for status enums. */
function status_label(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

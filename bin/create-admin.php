<?php
declare(strict_types=1);

/**
 * Create (or reset the password of) an admin account from the command line.
 *
 *   php bin/create-admin.php
 *   php bin/create-admin.php --email=owner@example.com --name="Owner" --role=super_admin
 *
 * The password is always typed interactively (hidden) — never passed as an argument,
 * so it doesn't end up in shell history or process lists.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Audit;

$opts = getopt('', ['email::', 'name::', 'role::']);

function ask(string $prompt, ?string $default = null): string
{
    $suffix = $default !== null ? " [{$default}]" : '';
    echo $prompt . $suffix . ': ';
    $line = trim((string) fgets(STDIN));
    return $line === '' && $default !== null ? $default : $line;
}

function askHidden(string $prompt): string
{
    echo $prompt . ': ';
    $isTty = function_exists('posix_isatty') && posix_isatty(STDIN);
    if ($isTty && DIRECTORY_SEPARATOR === '/') {
        shell_exec('stty -echo');
        $value = rtrim((string) fgets(STDIN), "\r\n");
        shell_exec('stty echo');
        echo PHP_EOL;
        return $value;
    }
    if (!$isTty) {
        return rtrim((string) fgets(STDIN), "\r\n"); // piped input (CI)
    }
    echo PHP_EOL . '(Windows: input will be visible) ';
    return rtrim((string) fgets(STDIN), "\r\n");
}

$email = mb_strtolower(trim($opts['email'] ?? ask('Admin email')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid email address.\n");
    exit(1);
}
$name = trim($opts['name'] ?? ask('Full name', 'Store Owner'));
$role = $opts['role'] ?? ask('Role (super_admin / manager / staff)', 'super_admin');
if (!in_array($role, ['super_admin', 'manager', 'staff'], true)) {
    fwrite(STDERR, "Invalid role.\n");
    exit(1);
}

$password = askHidden('Password (min 12 chars, letters + numbers)');
$confirm = askHidden('Confirm password');
if ($password !== $confirm) {
    fwrite(STDERR, "Passwords do not match.\n");
    exit(1);
}
if (mb_strlen($password) < 12 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    fwrite(STDERR, "Password must be at least 12 characters and include letters and numbers.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = Database::fetch('SELECT id FROM admin_users WHERE email = :e', ['e' => $email]);

if ($existing) {
    $answer = ask("An admin with {$email} exists. Reset password and set role to {$role}? (yes/no)", 'no');
    if (strtolower($answer) !== 'yes') {
        echo "Nothing changed.\n";
        exit(0);
    }
    Database::update('admin_users', ['password_hash' => $hash, 'role' => $role, 'name' => $name, 'status' => 'active'], 'id = :id', ['id' => $existing['id']]);
    Audit::log('admin.cli_reset', null, 'admin_users', (int) $existing['id'], ['email' => $email, 'role' => $role]);
    echo "Admin updated.\n";
} else {
    $id = Database::insert('admin_users', ['name' => $name, 'email' => $email, 'password_hash' => $hash, 'role' => $role]);
    Audit::log('admin.cli_create', null, 'admin_users', $id, ['email' => $email, 'role' => $role]);
    echo "Admin created (id {$id}). Sign in at " . url('/admin/login') . PHP_EOL;
}

<?php
/**
 * PHP Palm first-run setup.
 *
 * Runs after `composer create-project`, or by hand: `php app/scripts/setup.php`
 * (also `php app/scripts/palm.php setup`). Safe to run again:
 *   1. copies config/.env.example to config/.env when .env does not exist yet;
 *   2. creates the MySQL database named in .env if the server is reachable;
 *   3. runs the migrations and the default seeder (one admin user).
 * A missing database server is not an error: setup explains what to do and exits 0,
 * so `composer create-project` always finishes.
 */

$baseDir = dirname(__DIR__, 2);
$php = PHP_BINARY ?: 'php';

$say = function (string $text, string $color = '') {
    $codes = ['green' => '32', 'yellow' => '33', 'red' => '31', 'cyan' => '36'];
    $tty = function_exists('stream_isatty') && @stream_isatty(STDOUT);
    echo ($tty && isset($codes[$color])) ? "\033[{$codes[$color]}m{$text}\033[0m\n" : "{$text}\n";
};

$say('PHP Palm setup', 'cyan');

// 1. Environment file
$env = $baseDir . '/config/.env';
$example = $baseDir . '/config/.env.example';
if (is_file($env)) {
    $say('  config/.env already exists, keeping it');
} elseif (is_file($example) && copy($example, $env)) {
    $say('  Created config/.env from config/.env.example', 'green');
} else {
    $say('  Could not create config/.env (config/.env.example is missing)', 'red');
    exit(0);
}

// Make sure runtime folders exist
foreach (['storage/cache', 'storage/logs', 'storage/ratelimit', 'storage/files'] as $dir) {
    if (!is_dir($baseDir . '/' . $dir)) {
        @mkdir($baseDir . '/' . $dir, 0775, true);
    }
}

// 2. Database
$cfg = [];
foreach (file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
        continue;
    }
    [$key, $value] = array_map('trim', explode('=', $line, 2));
    $cfg[$key] = trim($value, "\"'");
}

$enabled = $cfg['DATABASE_ENABLED'] ?? 'true';
if ($enabled !== '' && !filter_var($enabled, FILTER_VALIDATE_BOOLEAN)) {
    $say('  Database is off (DATABASE_ENABLED=false): /users shows sample users from database/data/users.json', 'yellow');
    $say('  To use MySQL: set DATABASE_ENABLED=true in config/.env, then run: php app/scripts/palm.php setup');
    $say('Setup done. Start the server with: php app/scripts/palm.php serve', 'green');
    exit(0);
}

$driver = strtolower($cfg['DATABASE_DRIVER'] ?? 'mysql');
$name = $cfg['DATABASE_NAME'] ?? '';
$later = 'Set your database in config/.env, then run: php app/scripts/setup.php';

if ($driver !== 'mysql') {
    $say("  DATABASE_DRIVER is {$driver}: create the database yourself, then run: php app/scripts/palm.php migrate", 'yellow');
    exit(0);
}
if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
    $say('  DATABASE_NAME in config/.env must use only letters, numbers and _', 'yellow');
    $say('  ' . $later);
    exit(0);
}
if (!extension_loaded('pdo_mysql')) {
    $say('  The pdo_mysql PHP extension is not enabled, so the database was not created.', 'yellow');
    $say('  ' . $later);
    exit(0);
}

$host = $cfg['DATABASE_SERVER_NAME'] ?? 'localhost';
$port = (int)($cfg['DATABASE_PORT'] ?? 3306) ?: 3306;
try {
    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $cfg['DATABASE_USERNAME'] ?? 'root', $cfg['DATABASE_PASSWORD'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $say("  Database `{$name}` is ready on {$host}:{$port}", 'green');
} catch (Throwable $e) {
    $say("  Could not reach MySQL on {$host}:{$port} (" . $e->getMessage() . ')', 'yellow');
    $say('  Start MySQL (for example from XAMPP) or fix config/.env, then run: php app/scripts/setup.php');
    exit(0);
}

// 3. Migrations and default data
$palm = escapeshellarg($baseDir . '/app/scripts/palm.php');
foreach (['migrate', 'db:seed'] as $command) {
    passthru(escapeshellarg($php) . " {$palm} {$command}", $code);
    if ($code !== 0) {
        $say("  `palm {$command}` failed; fix the error above, then run: php app/scripts/setup.php", 'yellow');
        exit(0);
    }
}

$say('Setup done. Start the server with: php app/scripts/palm.php serve', 'green');

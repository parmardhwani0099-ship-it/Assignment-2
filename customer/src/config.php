<?php
declare(strict_types=1);

$envPath = dirname(__DIR__) . '/.env';
if (!is_file($envPath)) {
    throw new RuntimeException('Missing .env. Copy .env.example to .env and configure it.');
}
foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#')) continue;
    [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
    $value = trim($value);
    if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
        $value = substr($value, 1, -1);
    }
    putenv(trim($key) . '=' . $value);
    $_ENV[trim($key)] = $value;
}
$required = ['DB_HOST','DB_NAME','DB_USER','DB_PASS','APP_URL','POINTS_PER_CODE','ADMIN_SEED_EMAIL','ADMIN_SEED_PASSWORD','PEPPER'];
foreach ($required as $key) {
    if (getenv($key) === false) throw new RuntimeException("Missing environment variable: {$key}");
}
define('DB_HOST', (string)getenv('DB_HOST'));
define('DB_NAME', (string)getenv('DB_NAME'));
define('DB_USER', (string)getenv('DB_USER'));
define('DB_PASS', (string)getenv('DB_PASS'));
define('APP_URL', rtrim((string)getenv('APP_URL'), '/'));
define('POINTS_PER_CODE', (int)getenv('POINTS_PER_CODE'));
define('ADMIN_SEED_EMAIL', (string)getenv('ADMIN_SEED_EMAIL'));
define('ADMIN_SEED_PASSWORD', (string)getenv('ADMIN_SEED_PASSWORD'));
define('PEPPER', (string)getenv('PEPPER'));
if (strlen(PEPPER) < 32) throw new RuntimeException('PEPPER must contain at least 32 characters.');
if (POINTS_PER_CODE < 1) throw new RuntimeException('POINTS_PER_CODE must be positive.');

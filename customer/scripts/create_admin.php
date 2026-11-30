<?php
declare(strict_types=1);

// Run from the project root: php scripts/create_admin.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this script from the command line.\n");
}
require_once __DIR__ . '/../src/db.php';

$email = strtolower(trim(ADMIN_SEED_EMAIL));
$password = ADMIN_SEED_PASSWORD;
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
    fwrite(STDERR, "Set a valid ADMIN_SEED_EMAIL and a password of at least 12 characters in .env.\n");
    exit(1);
}

$pdo = db();
$find = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$find->execute([$email]);
$id = $find->fetchColumn();

if ($id) {
    $update = $pdo->prepare("UPDATE users SET password_hash = ?, role = 'admin' WHERE id = ?");
    $update->execute([password_hash($password, PASSWORD_DEFAULT), (int)$id]);
    echo "Existing account updated as admin: {$email}\n";
} else {
    $insert = $pdo->prepare("INSERT INTO users(email, password_hash, role) VALUES(?, ?, 'admin')");
    $insert->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
    echo "Admin account created: {$email}\n";
}

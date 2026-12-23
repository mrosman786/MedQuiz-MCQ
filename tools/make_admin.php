<?php
/**
 * Promote a user to admin.
 *
 * CLI:    php tools/make_admin.php you@example.com
 * Web:    /tools/make_admin.php?email=you@example.com&confirm=yes
 *
 * Idempotent. If the user already is admin, it just confirms.
 *
 * NOTE: Also adds the is_admin column if it does not yet exist, so this is
 *       safe to run against an old schema without re-running schema.sql.
 */

declare(strict_types=1);

require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/db.php';

$isCli = (PHP_SAPI === 'cli');
$email = '';

if ($isCli) {
    $email = strtolower(trim((string)($argv[1] ?? '')));
} else {
    if (($_GET['confirm'] ?? '') !== 'yes') {
        http_response_code(400);
        echo 'Add ?email=...&confirm=yes to promote a user to admin.';
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
    $email = strtolower(trim((string)($_GET['email'] ?? '')));
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Provide a valid email address.\n");
    exit(1);
}

$pdo = db();

// Make sure the column exists (idempotent).
$col = $pdo->query("SHOW COLUMNS FROM users LIKE 'is_admin'")->fetchAll();
if (!$col) {
    $pdo->exec('ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0');
    echo "Added is_admin column.\n";
}

$stmt = $pdo->prepare('UPDATE users SET is_admin = 1 WHERE email = ?');
$stmt->execute([$email]);
$rows = $stmt->rowCount();

if ($rows === 0) {
    $check = $pdo->prepare('SELECT id, is_admin FROM users WHERE email = ?');
    $check->execute([$email]);
    $found = $check->fetch();
    if (!$found) {
        echo "No user found with email: $email\n";
        exit(1);
    }
    echo "User already admin: $email\n";
    exit(0);
}

echo "Promoted to admin: $email\n";

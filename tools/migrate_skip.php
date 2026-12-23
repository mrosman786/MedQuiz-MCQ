<?php
/**
 * Idempotent migration: adds the `skipped` column to attempt_answers
 * to support the two-pass skip flow.
 *
 * Safe to run multiple times. Run it once after pulling these changes
 * onto a database that was created under the older schema.
 *
 * CLI:    php tools/migrate_skip.php
 * Web:    /tools/migrate_skip.php?confirm=yes
 */

declare(strict_types=1);

$isCli = (PHP_SAPI === 'cli');
if (!$isCli) {
    if (($_GET['confirm'] ?? '') !== 'yes') {
        http_response_code(400);
        echo 'Add ?confirm=yes to run the skip-flow migration.';
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
}

require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/db.php';

$pdo = db();

$cols = array_column(
    $pdo->query("SHOW COLUMNS FROM attempt_answers")->fetchAll(PDO::FETCH_ASSOC),
    'Field'
);

if (!in_array('skipped', $cols, true)) {
    $pdo->exec("ALTER TABLE attempt_answers
                ADD COLUMN skipped TINYINT(1) NOT NULL DEFAULT 0 AFTER is_correct");
    echo "Added attempt_answers.skipped\n";
} else {
    echo "attempt_answers.skipped already present.\n";
}

echo "Done.\n";

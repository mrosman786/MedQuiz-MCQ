<?php
/**
 * Idempotent migration: adds the subject column to `questions` and `attempts`
 * if missing, then back-fills subject on every existing question by parsing
 * the alphabetic prefix of source_code (e.g. "ANA00292" → "ANA").
 *
 * Safe to run multiple times. Run it after pulling these changes onto a DB
 * that already has data imported under the old schema.
 *
 * CLI:    php tools/migrate_subject.php
 * Web:    /tools/migrate_subject.php?confirm=yes
 */

declare(strict_types=1);

@set_time_limit(0);
@ini_set('memory_limit', '512M');

$isCli = (PHP_SAPI === 'cli');
if (!$isCli) {
    if (($_GET['confirm'] ?? '') !== 'yes') {
        http_response_code(400);
        echo 'Add ?confirm=yes to run the subject migration.';
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
}

require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/db.php';

$pdo = db();

// 1. Add subject columns if missing.
$cols = function(string $table) use ($pdo): array {
    return array_column($pdo->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_ASSOC), 'Field');
};

$qCols = $cols('questions');
if (!in_array('subject', $qCols, true)) {
    $pdo->exec("ALTER TABLE questions ADD COLUMN subject VARCHAR(8) NULL AFTER speciality");
    echo "Added questions.subject\n";
}

// Indexes (only add if not present)
$existingIndexes = array_column(
    $pdo->query("SHOW INDEX FROM questions")->fetchAll(PDO::FETCH_ASSOC),
    'Key_name'
);
if (!in_array('idx_spec_subject_paper', $existingIndexes, true)) {
    $pdo->exec("ALTER TABLE questions ADD INDEX idx_spec_subject_paper (speciality, subject, paper_no)");
    echo "Added idx_spec_subject_paper\n";
}
if (!in_array('idx_subject', $existingIndexes, true)) {
    $pdo->exec("ALTER TABLE questions ADD INDEX idx_subject (subject)");
    echo "Added idx_subject\n";
}

$aCols = $cols('attempts');
if (!in_array('subject', $aCols, true)) {
    $pdo->exec("ALTER TABLE attempts ADD COLUMN subject VARCHAR(8) NULL AFTER speciality");
    echo "Added attempts.subject\n";
}

// 2. Back-fill subject on questions where it's NULL but source_code has a prefix.
$select = $pdo->query("SELECT id, source_code FROM questions WHERE subject IS NULL AND source_code IS NOT NULL");
$update = $pdo->prepare("UPDATE questions SET subject = ? WHERE id = ?");
$count = 0;

$pdo->beginTransaction();
while ($row = $select->fetch(PDO::FETCH_ASSOC)) {
    if (preg_match('/^[A-Za-z]+/', (string)$row['source_code'], $m)) {
        $update->execute([strtoupper($m[0]), (int)$row['id']]);
        $count++;
    }
}
$pdo->commit();

echo "Back-filled subject on $count question(s).\n";
echo "Distinct subjects now in DB:\n";
$dist = $pdo->query("SELECT subject, COUNT(*) AS c FROM questions WHERE subject IS NOT NULL GROUP BY subject ORDER BY c DESC")->fetchAll(PDO::FETCH_ASSOC);
foreach ($dist as $d) echo "  {$d['subject']}: {$d['c']}\n";
echo "Done.\n";

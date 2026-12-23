<?php
/**
 * One-time CSV importer.
 *
 * Usage (CLI):
 *     php tools/import_csv.php
 *
 * Usage (browser, on shared hosting where CLI is not available):
 *     visit /tools/import_csv.php?confirm=yes
 *
 * Reads backup_mcq_questions_paper.csv from the project root and bulk-inserts
 * into the `questions` table. Speciality names are normalised so that the
 * "& vs AND" duplicates collapse into a single canonical label.
 *
 * SAFE TO RE-RUN: it truncates `questions` before inserting.
 */

declare(strict_types=1);

// Allow long imports.
@set_time_limit(0);
@ini_set('memory_limit', '512M');

// Cheap web-mode guard.
$isCli = (PHP_SAPI === 'cli');
if (!$isCli) {
    if (($_GET['confirm'] ?? '') !== 'yes') {
        http_response_code(400);
        echo 'Add ?confirm=yes to the URL to run the import. This will TRUNCATE the questions table.';
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
}

require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/db.php';

$csvPath = __DIR__ . '/../backup_mcq_questions_paper.csv';
if (!is_readable($csvPath)) {
    fwrite(STDERR, "Cannot read CSV at $csvPath\n");
    exit(1);
}

/**
 * Map any messy speciality string from the CSV to a canonical label.
 */
function canonical_speciality(string $raw): string {
    $s = trim($raw);
    $u = strtoupper($s);
    $map = [
        'MEDICINE AND ALLIED'        => 'MEDICINE & ALLIED',
        'MEDICINE & ALLIED'          => 'MEDICINE & ALLIED',
        'SURGERY AND ALLIED'         => 'SURGERY & ALLIED',
        'SURGERY & ALLIED'           => 'SURGERY & ALLIED',
        'OBSTETRICS AND GYNAECOLOGY' => 'OBSTETRICS & GYNAECOLOGY',
        'OBSTETRICS & GYNAECOLOGY'   => 'OBSTETRICS & GYNAECOLOGY',
        'E.N.T.'                     => 'E.N.T.',
        'ENT'                        => 'E.N.T.',
    ];
    return $map[$u] ?? $u;
}

$pdo = db();
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
$pdo->exec('TRUNCATE TABLE attempt_answers');
$pdo->exec('TRUNCATE TABLE questions');
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$fh = fopen($csvPath, 'r');
if (!$fh) { fwrite(STDERR, "fopen failed\n"); exit(1); }

$header = fgetcsv($fh);
if (!$header) { fwrite(STDERR, "empty csv\n"); exit(1); }
$idx = array_flip(array_map('trim', $header));

$required = ['opt_1','opt_2','opt_3','opt_4','opt_5','q_key','paper_no','spec_name','m_question'];
foreach ($required as $col) {
    if (!isset($idx[$col])) { fwrite(STDERR, "missing column: $col\n"); exit(1); }
}

$sql = 'INSERT INTO questions
    (speciality, subject, paper_no, question, opt_1, opt_2, opt_3, opt_4, opt_5, answer, source_code)
    VALUES ';
$placeholdersRow = '(?,?,?,?,?,?,?,?,?,?,?)';

$pdo->beginTransaction();
$batchSize = 500;
$batch = [];
$params = [];
$total = 0;
$skipped = 0;

while (($row = fgetcsv($fh)) !== false) {
    $get = static function(string $col) use ($row, $idx) {
        return isset($idx[$col]) ? trim((string)($row[$idx[$col]] ?? '')) : '';
    };

    $question = $get('m_question');
    $answer   = strtoupper($get('q_key'));
    $paper    = (int)$get('paper_no');
    $spec     = canonical_speciality($get('spec_name'));

    if ($question === '' || !in_array($answer, ['A','B','C','D','E'], true) || $paper < 1 || $spec === '') {
        $skipped++;
        continue;
    }

    $sourceCode = $get('q_com_no');
    $subject = null;
    if (preg_match('/^[A-Za-z]+/', $sourceCode, $m)) {
        $subject = strtoupper($m[0]);
    }

    $batch[] = $placeholdersRow;
    array_push($params,
        $spec,
        $subject,
        $paper,
        $question,
        $get('opt_1'),
        $get('opt_2'),
        $get('opt_3'),
        $get('opt_4'),
        $get('opt_5'),
        $answer,
        $sourceCode
    );
    $total++;

    if (count($batch) >= $batchSize) {
        $stmt = $pdo->prepare($sql . implode(',', $batch));
        $stmt->execute($params);
        $batch = [];
        $params = [];
    }
}

if (!empty($batch)) {
    $stmt = $pdo->prepare($sql . implode(',', $batch));
    $stmt->execute($params);
}

$pdo->commit();
fclose($fh);

echo "Imported: $total\n";
echo "Skipped:  $skipped\n";
echo "Done.\n";

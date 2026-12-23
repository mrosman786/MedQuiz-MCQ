<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$attemptId = (int)($_GET['aid'] ?? 0);
$attempt   = $attemptId ? db_one(
    'SELECT * FROM attempts WHERE id = ? AND user_id = ?',
    [$attemptId, (int)$user['id']]
) : null;

if (!$attempt) {
    $_SESSION['flash_error'] = 'Quiz not found.';
    redirect('start.php');
}
if ($attempt['status'] === 'completed') {
    redirect('result.php?id=' . $attemptId);
}

$tally = db_one(
    'SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN selected IS NULL THEN 1 ELSE 0 END) AS unattempted,
        SUM(is_correct) AS correct
     FROM attempt_answers WHERE attempt_id = ?',
    [$attemptId]
);

$total       = (int)$tally['total'];
$correct     = (int)$tally['correct'];
$unattempted = (int)$tally['unattempted'];
$wrong       = $total - $correct - $unattempted;

$durationSeconds = max(0, time() - strtotime($attempt['started_at']));

db_run(
    'UPDATE attempts
     SET status = "completed",
         correct_count = ?,
         wrong_count = ?,
         unattempted_count = ?,
         completed_at = NOW(),
         duration_seconds = ?
     WHERE id = ?',
    [$correct, $wrong, $unattempted, $durationSeconds, $attemptId]
);

redirect('result.php?id=' . $attemptId);

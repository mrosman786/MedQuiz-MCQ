<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/labels.php';
$user = require_login();

$attemptId = (int)($_GET['id'] ?? 0);
$attempt   = $attemptId ? db_one(
    'SELECT * FROM attempts WHERE id = ? AND user_id = ?',
    [$attemptId, (int)$user['id']]
) : null;

if (!$attempt || $attempt['status'] !== 'completed') {
    $_SESSION['flash_error'] = 'Result not available.';
    redirect('dashboard.php');
}

$total = (int)$attempt['total_questions'];
$correct = (int)$attempt['correct_count'];
$wrong = (int)$attempt['wrong_count'];
$unattempted = (int)$attempt['unattempted_count'];
$pct = $total > 0 ? round(($correct / $total) * 100) : 0;

$secs = (int)$attempt['duration_seconds'];
$mm = floor($secs / 60);
$ss = $secs % 60;
$timeText = $mm > 0 ? sprintf('%dm %02ds', $mm, $ss) : sprintf('%ds', $ss);

$verdict = $pct >= 80 ? 'Excellent work — keep it tight.' :
           ($pct >= 60 ? 'Solid run. A few gaps worth a second look.' :
           ($pct >= 40 ? 'Mixed result — review the misses below.' :
                          'Tough one. Review carefully and try again.'));

$modeLabel = attempt_label($attempt);

$pageTitle = 'Your score';
$activeNav = 'practice';
require __DIR__ . '/includes/header.php';
?>

<section class="card card--hero">
    <span class="pill" style="background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.2);color:#fff;">
        <?= e($modeLabel) ?>
    </span>
    <h1 style="margin-top:14px;margin-bottom:6px;">Quiz complete.</h1>
    <p class="muted" style="font-size:1.05rem;"><?= e($verdict) ?></p>
</section>

<section class="card mt-4 center" style="padding:36px 24px;">
    <div class="score-ring" data-pct="<?= $pct ?>" style="--pct: 0;">
        <div class="score-ring__inner">
            <div class="score-ring__pct"><?= $pct ?>%</div>
            <div class="score-ring__lbl"><?= $correct ?> / <?= $total ?> correct</div>
        </div>
    </div>

    <div class="grid grid-3 mt-6">
        <div class="stat" style="text-align:left;">
            <span class="stat__label" style="color:var(--good);">Correct</span>
            <span class="stat__value" style="color:var(--good);"><?= $correct ?></span>
        </div>
        <div class="stat" style="text-align:left;">
            <span class="stat__label" style="color:var(--bad);">Wrong</span>
            <span class="stat__value" style="color:var(--bad);"><?= $wrong ?></span>
        </div>
        <div class="stat" style="text-align:left;">
            <span class="stat__label">Skipped</span>
            <span class="stat__value"><?= $unattempted ?></span>
        </div>
    </div>

    <div class="row mt-4" style="justify-content:center;">
        <span class="pill">⏱ <?= e($timeText) ?></span>
        <span class="pill"><?= e(date('j M Y, g:ia', strtotime($attempt['completed_at']))) ?></span>
    </div>

    <div class="row mt-6" style="justify-content:center;">
        <a href="attempt.php?id=<?= $attemptId ?>" class="btn btn--brand">Review answers</a>
        <a href="start.php" class="btn btn--primary">Practise again</a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

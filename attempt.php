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
    $_SESSION['flash_error'] = 'Attempt not available.';
    redirect('history.php');
}

$rows = db_all(
    'SELECT aa.position, aa.selected, aa.is_correct,
            q.question, q.opt_1, q.opt_2, q.opt_3, q.opt_4, q.opt_5,
            q.answer, q.speciality, q.subject, q.paper_no
     FROM attempt_answers aa
     JOIN questions q ON q.id = aa.question_id
     WHERE aa.attempt_id = ?
     ORDER BY aa.position ASC',
    [$attemptId]
);

$total       = (int)$attempt['total_questions'];
$correct     = (int)$attempt['correct_count'];
$pct         = $total > 0 ? round(($correct/$total)*100) : 0;
$modeLabel   = attempt_label($attempt);

$pageTitle = 'Review';
$activeNav = 'history';
require __DIR__ . '/includes/header.php';
?>

<div class="row row--between mb-4" style="align-items:flex-end;">
    <div>
        <span class="pill pill--brand"><?= e($modeLabel) ?></span>
        <h1 class="mt-2 mb-0">Review.</h1>
        <p class="muted mt-2 mb-0"><?= $correct ?>/<?= $total ?> correct · <?= $pct ?>%</p>
    </div>
    <a href="history.php" class="btn btn--ghost hide-mobile">← Back</a>
</div>

<div class="stack-lg">
<?php foreach ($rows as $r):
    $opts = ['A'=>$r['opt_1'],'B'=>$r['opt_2'],'C'=>$r['opt_3'],'D'=>$r['opt_4'],'E'=>$r['opt_5']];
    $sel  = $r['selected'];
    $ans  = $r['answer'];
?>
    <div class="qcard" style="animation:none;">
        <header class="qcard__meta">
            <span class="qcard__crumb qcard__crumb--lead"><?= e(mb_convert_case(mb_strtolower($r['speciality']), MB_CASE_TITLE)) ?></span>
            <?php if (!empty($r['subject'])): ?>
                <span class="qcard__sep">·</span>
                <span class="qcard__crumb"><?= e(subject_label($r['subject'])) ?></span>
            <?php endif; ?>
            <span class="qcard__sep">·</span>
            <span class="qcard__crumb">Paper <?= (int)$r['paper_no'] ?></span>
            <?php if ($sel === null): ?>
                <span class="qcard__flag" style="background:var(--ink-300);box-shadow:none;">Skipped</span>
            <?php elseif ($r['is_correct']): ?>
                <span class="qcard__flag" style="background:linear-gradient(135deg,var(--good),#1F6B4E);box-shadow:0 4px 10px -4px rgba(46,125,91,.5);">✓ Correct</span>
            <?php else: ?>
                <span class="qcard__flag" style="background:linear-gradient(135deg,var(--bad),#A52933);box-shadow:0 4px 10px -4px rgba(200,51,61,.5);">✗ Wrong</span>
            <?php endif; ?>
        </header>
        <div class="qcard__rule"></div>

        <div class="qcard__q"><span class="qcard__qnum"><?= (int)$r['position'] ?></span><?= nl2br(e(trim($r['question']))) ?></div>

        <ul class="options">
        <?php foreach ($opts as $letter => $text):
            if ($text === null || trim((string)$text) === '') continue;
            $cls = '';
            if ($letter === $ans) $cls = 'is-correct';
            elseif ($letter === $sel && $sel !== $ans) $cls = 'is-wrong';
        ?>
            <li class="opt <?= $cls ?>" style="cursor:default;">
                <span class="opt__letter"><?= $letter ?></span>
                <span class="opt__text"><?= nl2br(e(trim((string)$text))) ?></span>
            </li>
        <?php endforeach; ?>
        </ul>

        <?php if ($sel !== null && $sel !== $ans): ?>
            <p class="muted tiny mt-3 mb-0">Your answer: <strong><?= e($sel) ?></strong> · Correct: <strong><?= e($ans) ?></strong></p>
        <?php elseif ($sel === null): ?>
            <p class="muted tiny mt-3 mb-0">Correct answer: <strong><?= e($ans) ?></strong></p>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
</div>

<div class="row mt-6" style="justify-content:center;">
    <a href="start.php" class="btn btn--primary">Practise again</a>
    <a href="history.php" class="btn btn--ghost">Back to history</a>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/labels.php';
$me = require_admin();

$uid = (int)($_GET['id'] ?? 0);
$u   = $uid ? db_one('SELECT id, full_name, email, dob, is_admin, created_at, last_login_at FROM users WHERE id = ?', [$uid]) : null;

if (!$u) {
    $_SESSION['flash_error'] = 'Student not found.';
    redirect('users.php');
}

$stats = db_one(
    'SELECT
        COUNT(*) AS attempts,
        COALESCE(SUM(total_questions), 0) AS questions,
        COALESCE(SUM(correct_count), 0)   AS correct,
        COALESCE(SUM(duration_seconds), 0) AS total_seconds
     FROM attempts WHERE user_id = ? AND status = "completed"',
    [$uid]
) ?: [];

$attempts = (int)($stats['attempts']  ?? 0);
$questions = (int)($stats['questions'] ?? 0);
$correct   = (int)($stats['correct']   ?? 0);
$accuracy  = $questions > 0 ? round(($correct / $questions) * 100) : 0;
$totalMin  = round(((int)($stats['total_seconds'] ?? 0)) / 60);

$bySpec = db_all(
    'SELECT speciality, COUNT(*) AS attempts,
            COALESCE(SUM(correct_count),0) AS c, COALESCE(SUM(total_questions),0) AS t
     FROM attempts
     WHERE user_id = ? AND status = "completed" AND speciality IS NOT NULL
     GROUP BY speciality
     ORDER BY attempts DESC',
    [$uid]
);

$bySubject = db_all(
    'SELECT subject, COUNT(*) AS attempts,
            COALESCE(SUM(correct_count),0) AS c, COALESCE(SUM(total_questions),0) AS t
     FROM attempts
     WHERE user_id = ? AND status = "completed" AND subject IS NOT NULL
     GROUP BY subject
     ORDER BY attempts DESC',
    [$uid]
);

$rows = db_all(
    'SELECT id, mode, speciality, subject, paper_no, total_questions, correct_count,
            wrong_count, unattempted_count, completed_at, duration_seconds
     FROM attempts WHERE user_id = ? AND status = "completed"
     ORDER BY started_at DESC LIMIT 30',
    [$uid]
);

$pageTitle = 'Admin · ' . $u['full_name'];
$activeNav = 'admin-users';
$assetBase = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="row mb-3" style="gap:6px;">
    <a href="users.php" class="muted tiny uppercase">← All students</a>
</div>

<section class="card card--hero">
    <span class="pill" style="background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.2);color:#fff;">
        Student profile
    </span>
    <h1 style="margin-top:12px;margin-bottom:8px;"><?= e($u['full_name']) ?></h1>
    <p class="muted" style="font-size:1rem;">
        <?= e($u['email']) ?> · DOB <?= e(date('j M Y', strtotime($u['dob']))) ?> ·
        joined <?= e(date('j M Y', strtotime($u['created_at']))) ?>
        <?php if ($u['last_login_at']): ?> · last login <?= e(date('j M, g:ia', strtotime($u['last_login_at']))) ?><?php endif; ?>
        <?php if ($u['is_admin']): ?> · <span class="pill pill--accent">Admin</span><?php endif; ?>
    </p>
</section>

<section class="grid grid-3 mt-4">
    <div class="stat">
        <span class="stat__label">Attempts</span>
        <span class="stat__value"><?= number_format($attempts) ?></span>
    </div>
    <div class="stat">
        <span class="stat__label">Accuracy</span>
        <span class="stat__value"><?= $accuracy ?>%</span>
        <span class="muted tiny"><?= number_format($correct) ?>/<?= number_format($questions) ?> correct</span>
    </div>
    <div class="stat">
        <span class="stat__label">Time spent</span>
        <span class="stat__value"><?= $totalMin ?>m</span>
        <span class="muted tiny">across all completed quizzes</span>
    </div>
</section>

<?php if ($bySpec || $bySubject): ?>
<section class="grid grid-2 mt-6">
    <?php if ($bySpec): ?>
    <div class="card">
        <h3>By speciality</h3>
        <div class="row-list">
            <?php foreach ($bySpec as $s):
                $acc = $s['t'] > 0 ? round(($s['c']/$s['t'])*100) : 0;
                $tone = $acc >= 70 ? 'pill--good' : ($acc >= 40 ? 'pill--accent' : 'pill--bad');
            ?>
                <div class="row-item">
                    <div class="row-item__main">
                        <div class="row-item__title"><?= e(mb_convert_case(mb_strtolower($s['speciality']), MB_CASE_TITLE)) ?></div>
                        <div class="row-item__sub"><?= (int)$s['attempts'] ?> attempts · <?= (int)$s['c'] ?>/<?= (int)$s['t'] ?> correct</div>
                    </div>
                    <span class="pill <?= $tone ?>"><?= $acc ?>%</span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($bySubject): ?>
    <div class="card">
        <h3>By subject</h3>
        <div class="row-list">
            <?php foreach ($bySubject as $s):
                $acc = $s['t'] > 0 ? round(($s['c']/$s['t'])*100) : 0;
                $tone = $acc >= 70 ? 'pill--good' : ($acc >= 40 ? 'pill--accent' : 'pill--bad');
            ?>
                <div class="row-item">
                    <div class="row-item__main">
                        <div class="row-item__title"><?= e(subject_label($s['subject'])) ?> <span class="muted">(<?= e($s['subject']) ?>)</span></div>
                        <div class="row-item__sub"><?= (int)$s['attempts'] ?> attempts · <?= (int)$s['c'] ?>/<?= (int)$s['t'] ?> correct</div>
                    </div>
                    <span class="pill <?= $tone ?>"><?= $acc ?>%</span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="mt-6">
    <h3>Recent attempts</h3>
    <?php if (!$rows): ?>
        <p class="muted">No completed attempts yet.</p>
    <?php else: ?>
        <div class="row-list">
            <?php foreach ($rows as $a):
                $pct = $a['total_questions']>0 ? round(($a['correct_count']/$a['total_questions'])*100) : 0;
                $secs = (int)$a['duration_seconds'];
            ?>
                <div class="row-item">
                    <div class="row-item__main">
                        <div class="row-item__title"><?= e(attempt_label($a)) ?></div>
                        <div class="row-item__sub">
                            <?= (int)$a['correct_count'] ?>/<?= (int)$a['total_questions'] ?> ·
                            ⏱ <?= floor($secs/60) ?>m <?= sprintf('%02d', $secs%60) ?>s ·
                            <?= e(date('j M Y, g:ia', strtotime($a['completed_at']))) ?>
                        </div>
                    </div>
                    <span class="pill <?= $pct>=70?'pill--good':($pct>=40?'pill--accent':'pill--bad') ?>"><?= $pct ?>%</span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

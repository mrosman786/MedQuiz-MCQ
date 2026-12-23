<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/labels.php';
$user = require_login();

$stats = db_one(
    'SELECT
        COUNT(*)                                  AS attempts,
        COALESCE(SUM(total_questions), 0)         AS questions,
        COALESCE(SUM(correct_count), 0)           AS correct,
        COALESCE(SUM(wrong_count + unattempted_count), 0) AS missed
     FROM attempts
     WHERE user_id = ? AND status = "completed"',
    [(int)$user['id']]
) ?: ['attempts'=>0,'questions'=>0,'correct'=>0,'missed'=>0];

$accuracy = ((int)$stats['questions']) > 0
    ? round(((int)$stats['correct'] / max(1, (int)$stats['questions'])) * 100)
    : 0;

$recent = db_all(
    'SELECT id, mode, speciality, subject, paper_no, total_questions, correct_count, completed_at
     FROM attempts
     WHERE user_id = ? AND status = "completed"
     ORDER BY started_at DESC
     LIMIT 4',
    [(int)$user['id']]
);

$totalQuestions = (int)(db_one('SELECT COUNT(*) AS c FROM questions')['c'] ?? 0);

$pageTitle = 'Home';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

<section class="card card--hero">
    <span class="pill" style="background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.2);color:#fff;">
        <span class="dot" style="color:var(--amber);"></span> FCPS-I bank · <?= number_format($totalQuestions) ?> questions
    </span>
    <h1 style="margin-top:18px;">Hello, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h1>
    <p class="muted" style="font-size:1.05rem;max-width:46ch;">
        Drill smarter, not longer. Pick a mode below and we'll line up a fresh set.
    </p>
    <div class="row mt-4">
        <a href="start.php" class="btn btn--primary btn--lg">Start practising</a>
        <a href="history.php" class="btn btn--ghost btn--lg" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.18);color:#fff;">View history</a>
    </div>
</section>

<section class="grid grid-3 mt-4">
    <div class="stat">
        <span class="stat__label">Attempts</span>
        <span class="stat__value"><?= number_format((int)$stats['attempts']) ?></span>
        <span class="muted tiny">Completed quizzes</span>
    </div>
    <div class="stat">
        <span class="stat__label">Questions answered</span>
        <span class="stat__value"><?= number_format((int)$stats['questions']) ?></span>
        <span class="muted tiny"><?= number_format((int)$stats['correct']) ?> correct</span>
    </div>
    <div class="stat">
        <span class="stat__label">Accuracy</span>
        <span class="stat__value"><?= $accuracy ?>%</span>
        <span class="muted tiny">All-time average</span>
    </div>
</section>

<section class="mt-6">
    <div class="row row--between mb-3">
        <h2 class="mb-0">Recent attempts</h2>
        <a href="history.php" class="muted tiny uppercase">See all →</a>
    </div>

    <?php if (!$recent): ?>
        <div class="card empty">
            <div class="empty__icon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            </div>
            <h3 style="color:var(--ink-700);">No attempts yet</h3>
            <p>Start your first quiz to see your progress here.</p>
            <a href="start.php" class="btn btn--brand mt-3">Begin a quiz</a>
        </div>
    <?php else: ?>
        <div class="row-list">
            <?php foreach ($recent as $a):
                $pct = $a['total_questions'] > 0 ? round(($a['correct_count']/$a['total_questions'])*100) : 0;
            ?>
                <a href="attempt.php?id=<?= (int)$a['id'] ?>" class="row-item">
                    <div class="row-item__main">
                        <div class="row-item__title"><?= e(attempt_label($a)) ?></div>
                        <div class="row-item__sub">
                            <?= (int)$a['correct_count'] ?>/<?= (int)$a['total_questions'] ?> correct ·
                            <?= e(date('j M, g:ia', strtotime($a['completed_at']))) ?>
                        </div>
                    </div>
                    <div class="row-item__score"><?= $pct ?>%</div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

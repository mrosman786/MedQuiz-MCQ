<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/labels.php';
$user = require_login();

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$total = (int)(db_one(
    'SELECT COUNT(*) AS c FROM attempts WHERE user_id = ? AND status = "completed"',
    [(int)$user['id']]
)['c'] ?? 0);

$rows = db_all(
    'SELECT id, mode, speciality, subject, paper_no, total_questions, correct_count, wrong_count, unattempted_count,
            completed_at, duration_seconds
     FROM attempts
     WHERE user_id = ? AND status = "completed"
     ORDER BY started_at DESC
     LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset,
    [(int)$user['id']]
);

$pages = (int)max(1, ceil($total / $perPage));

$pageTitle = 'History';
$activeNav = 'history';
require __DIR__ . '/includes/header.php';
?>

<div class="row row--between mb-4" style="align-items:flex-end;">
    <div>
        <span class="pill pill--brand">All attempts</span>
        <h1 class="mt-2 mb-0">Your history.</h1>
    </div>
    <a href="start.php" class="btn btn--primary hide-mobile">+ New quiz</a>
</div>

<?php if (!$rows): ?>
    <div class="card empty">
        <div class="empty__icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 7v5l3 2"/></svg>
        </div>
        <h3 style="color:var(--ink-700);">No attempts yet</h3>
        <p>Start a quiz and your scores will land here.</p>
        <a href="start.php" class="btn btn--brand mt-3">Start a quiz</a>
    </div>
<?php else: ?>
    <div class="row-list">
        <?php foreach ($rows as $a):
            $pct = $a['total_questions'] > 0 ? round(($a['correct_count']/$a['total_questions'])*100) : 0;
            $secs = (int)$a['duration_seconds'];
            $mm = floor($secs/60);
            $tone = $pct >= 70 ? 'pill--good' : ($pct >= 40 ? 'pill--accent' : 'pill--bad');
        ?>
            <a href="attempt.php?id=<?= (int)$a['id'] ?>" class="row-item">
                <div class="row-item__main">
                    <div class="row-item__title"><?= e(attempt_label($a)) ?></div>
                    <div class="row-item__sub">
                        <?= (int)$a['correct_count'] ?> / <?= (int)$a['total_questions'] ?> correct ·
                        ⏱ <?= $mm ?>m <?= sprintf('%02d', $secs%60) ?>s ·
                        <?= e(date('j M Y, g:ia', strtotime($a['completed_at']))) ?>
                    </div>
                </div>
                <span class="pill <?= $tone ?>"><?= $pct ?>%</span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
        <div class="row mt-6" style="justify-content:center;gap:6px;">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a href="?page=<?= $p ?>" class="chip <?= $p===$page?'is-on':'' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

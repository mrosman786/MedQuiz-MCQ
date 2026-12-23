<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/labels.php';
$me = require_admin();

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset  = ($page - 1) * $perPage;

$total = (int)(db_one(
    'SELECT COUNT(*) AS c FROM attempts WHERE status = "completed"'
)['c'] ?? 0);

$rows = db_all(
    'SELECT a.id, a.mode, a.speciality, a.subject, a.paper_no, a.total_questions, a.correct_count,
            a.duration_seconds, a.completed_at,
            u.id AS uid, u.full_name, u.email
     FROM attempts a
     JOIN users u ON u.id = a.user_id
     WHERE a.status = "completed"
     ORDER BY a.completed_at DESC
     LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset
);

$pages = max(1, (int)ceil($total / $perPage));

$pageTitle = 'Admin · Attempts';
$activeNav = 'admin-attempts';
$assetBase = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="row row--between mb-3" style="align-items:flex-end;">
    <div>
        <span class="pill pill--brand">Admin</span>
        <h1 class="mt-2 mb-0">All attempts.</h1>
        <p class="muted mt-2 mb-0"><?= number_format($total) ?> completed across all students</p>
    </div>
</div>

<nav class="row mb-4" style="gap:8px;flex-wrap:wrap;">
    <a href="index.php" class="chip">Overview</a>
    <a href="users.php" class="chip">Students</a>
    <a href="attempts.php" class="chip is-on">Attempts</a>
</nav>

<?php if (!$rows): ?>
    <div class="card empty">
        <h3 style="color:var(--ink-700);">Nothing here yet</h3>
        <p>No students have finished a quiz.</p>
    </div>
<?php else: ?>
    <div class="row-list">
        <?php foreach ($rows as $a):
            $pct = $a['total_questions']>0 ? round(($a['correct_count']/$a['total_questions'])*100) : 0;
            $secs = (int)$a['duration_seconds'];
        ?>
            <a href="user.php?id=<?= (int)$a['uid'] ?>" class="row-item" style="gap:12px;">
                <span class="avatar" style="width:36px;height:36px;border-radius:50%;background:var(--ink-700);color:#fff;display:grid;place-items:center;font-weight:600;font-size:.84rem;">
                    <?= e(strtoupper(mb_substr($a['full_name'], 0, 1))) ?>
                </span>
                <div class="row-item__main">
                    <div class="row-item__title"><?= e($a['full_name']) ?> <span class="muted" style="font-weight:400;">— <?= e(attempt_label($a)) ?></span></div>
                    <div class="row-item__sub">
                        <?= e($a['email']) ?> ·
                        <?= (int)$a['correct_count'] ?>/<?= (int)$a['total_questions'] ?> ·
                        ⏱ <?= floor($secs/60) ?>m <?= sprintf('%02d', $secs%60) ?>s ·
                        <?= e(date('j M Y, g:ia', strtotime($a['completed_at']))) ?>
                    </div>
                </div>
                <span class="pill <?= $pct>=70?'pill--good':($pct>=40?'pill--accent':'pill--bad') ?>"><?= $pct ?>%</span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
        <div class="row mt-6" style="justify-content:center;gap:6px;flex-wrap:wrap;">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a href="?page=<?= $p ?>" class="chip <?= $p===$page?'is-on':'' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

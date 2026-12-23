<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/labels.php';
$me = require_admin();

$totalUsers     = (int)(db_one('SELECT COUNT(*) AS c FROM users')['c'] ?? 0);
$totalAttempts  = (int)(db_one('SELECT COUNT(*) AS c FROM attempts WHERE status = "completed"')['c'] ?? 0);
$totalQuestions = (int)(db_one('SELECT COUNT(*) AS c FROM questions')['c'] ?? 0);
$activeWeek     = (int)(db_one('SELECT COUNT(DISTINCT user_id) AS c FROM attempts WHERE started_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')['c'] ?? 0);
$signupsWeek    = (int)(db_one('SELECT COUNT(*) AS c FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')['c'] ?? 0);

$avgAcc = db_one(
    'SELECT
        COALESCE(SUM(correct_count), 0) AS c,
        COALESCE(SUM(total_questions), 0) AS t
     FROM attempts WHERE status = "completed"'
);
$avgPct = ((int)$avgAcc['t']) > 0 ? round(((int)$avgAcc['c'] / (int)$avgAcc['t']) * 100) : 0;

// Daily attempts last 14 days for the spark chart.
$daily = db_all(
    'SELECT DATE(completed_at) AS d, COUNT(*) AS c
     FROM attempts
     WHERE status = "completed" AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
     GROUP BY DATE(completed_at)
     ORDER BY d ASC'
);
$daysMap = [];
foreach ($daily as $r) $daysMap[$r['d']] = (int)$r['c'];
$series = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $series[] = ['d' => $d, 'c' => (int)($daysMap[$d] ?? 0)];
}
$maxC = max(1, max(array_column($series, 'c')));

$topSpec = db_all(
    'SELECT speciality, COUNT(*) AS attempts,
            COALESCE(SUM(correct_count),0) AS c, COALESCE(SUM(total_questions),0) AS t
     FROM attempts
     WHERE status = "completed" AND speciality IS NOT NULL
     GROUP BY speciality
     ORDER BY attempts DESC
     LIMIT 6'
);

$recent = db_all(
    'SELECT a.id, a.completed_at, a.mode, a.speciality, a.subject, a.paper_no,
            a.total_questions, a.correct_count, u.full_name, u.email, u.id AS uid
     FROM attempts a JOIN users u ON u.id = a.user_id
     WHERE a.status = "completed"
     ORDER BY a.completed_at DESC
     LIMIT 8'
);

$topSubject = db_all(
    'SELECT subject, COUNT(*) AS attempts,
            COALESCE(SUM(correct_count),0) AS c, COALESCE(SUM(total_questions),0) AS t
     FROM attempts
     WHERE status = "completed" AND subject IS NOT NULL
     GROUP BY subject
     ORDER BY attempts DESC
     LIMIT 6'
);

$pageTitle = 'Admin · Overview';
$activeNav = 'admin-home';
$assetBase = '../';
require __DIR__ . '/../includes/header.php';
?>

<section class="card card--hero">
    <span class="pill" style="background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.2);color:#fff;">
        Admin
    </span>
    <h1 style="margin-top:14px;">Platform overview.</h1>
    <p class="muted" style="font-size:1.05rem;max-width:60ch;">
        Live numbers across the whole MedQuiz platform. Use the tabs below to drill into students and attempts.
    </p>
    <div class="row mt-4">
        <a href="users.php" class="btn btn--primary">Manage students</a>
        <a href="attempts.php" class="btn btn--ghost" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.18);color:#fff;">Recent attempts</a>
    </div>
</section>

<nav class="row mt-4" style="gap:8px;flex-wrap:wrap;">
    <a href="index.php" class="chip is-on">Overview</a>
    <a href="users.php" class="chip">Students</a>
    <a href="attempts.php" class="chip">Attempts</a>
</nav>

<section class="grid grid-3 mt-4">
    <div class="stat">
        <span class="stat__label">Total students</span>
        <span class="stat__value"><?= number_format($totalUsers) ?></span>
        <span class="muted tiny">+<?= $signupsWeek ?> in last 7 days</span>
    </div>
    <div class="stat">
        <span class="stat__label">Completed attempts</span>
        <span class="stat__value"><?= number_format($totalAttempts) ?></span>
        <span class="muted tiny"><?= $activeWeek ?> active students this week</span>
    </div>
    <div class="stat">
        <span class="stat__label">Question bank</span>
        <span class="stat__value"><?= number_format($totalQuestions) ?></span>
        <span class="muted tiny">Average accuracy <?= $avgPct ?>%</span>
    </div>
</section>

<section class="card mt-6">
    <div class="row row--between mb-3">
        <h3 class="mb-0">Attempts · last 14 days</h3>
        <span class="muted tiny"><?= array_sum(array_column($series, 'c')) ?> total</span>
    </div>
    <div style="display:flex;align-items:flex-end;gap:6px;height:120px;padding-top:14px;">
        <?php foreach ($series as $row):
            $h = (int)round(($row['c'] / $maxC) * 100);
            $hPct = $h <= 0 ? 4 : max(8, $h);
        ?>
            <div title="<?= e(date('j M', strtotime($row['d']))) ?>: <?= $row['c'] ?>"
                 style="flex:1;background:linear-gradient(180deg, var(--brand) 0%, var(--brand-2) 100%);
                        height:<?= $hPct ?>%;border-radius:6px 6px 2px 2px;min-height:6px;
                        opacity:<?= $row['c']>0?1:.18 ?>;"></div>
        <?php endforeach; ?>
    </div>
    <div style="display:flex;justify-content:space-between;margin-top:8px;color:var(--ink-300);font-size:.74rem;">
        <span><?= e(date('j M', strtotime($series[0]['d']))) ?></span>
        <span>Today</span>
    </div>
</section>

<section class="grid grid-2 mt-6">
    <div class="card">
        <h3>Top specialities</h3>
        <?php if (!$topSpec): ?>
            <p class="muted">No attempts yet.</p>
        <?php else: ?>
            <div class="row-list">
                <?php foreach ($topSpec as $s):
                    $acc = $s['t'] > 0 ? round(($s['c']/$s['t'])*100) : 0;
                ?>
                    <div class="row-item">
                        <div class="row-item__main">
                            <div class="row-item__title"><?= e($s['speciality']) ?></div>
                            <div class="row-item__sub"><?= number_format((int)$s['attempts']) ?> attempts · <?= $acc ?>% avg</div>
                        </div>
                        <span class="pill pill--brand"><?= number_format((int)$s['attempts']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Top subjects</h3>
        <?php if (!$topSubject): ?>
            <p class="muted">No subject data yet.</p>
        <?php else: ?>
            <div class="row-list">
                <?php foreach ($topSubject as $s):
                    $acc = $s['t'] > 0 ? round(($s['c']/$s['t'])*100) : 0;
                ?>
                    <div class="row-item">
                        <div class="row-item__main">
                            <div class="row-item__title"><?= e(subject_label($s['subject'])) ?> <span class="muted">(<?= e($s['subject']) ?>)</span></div>
                            <div class="row-item__sub"><?= number_format((int)$s['attempts']) ?> attempts · <?= $acc ?>% avg</div>
                        </div>
                        <span class="pill pill--accent"><?= number_format((int)$s['attempts']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="card mt-6">
        <div class="row row--between mb-3">
            <h3 class="mb-0">Recent attempts</h3>
            <a href="attempts.php" class="muted tiny uppercase">See all →</a>
        </div>
        <?php if (!$recent): ?>
            <p class="muted">No attempts yet.</p>
        <?php else: ?>
            <div class="row-list">
                <?php foreach ($recent as $a):
                    $pct = $a['total_questions'] > 0 ? round(($a['correct_count']/$a['total_questions'])*100) : 0;
                ?>
                    <a href="user.php?id=<?= (int)$a['uid'] ?>" class="row-item">
                        <div class="row-item__main">
                            <div class="row-item__title"><?= e($a['full_name']) ?> <span class="muted" style="font-weight:400;">— <?= e(attempt_label($a)) ?></span></div>
                            <div class="row-item__sub">
                                <?= (int)$a['correct_count'] ?>/<?= (int)$a['total_questions'] ?> ·
                                <?= e(date('j M, g:ia', strtotime($a['completed_at']))) ?>
                            </div>
                        </div>
                        <span class="pill <?= $pct>=70?'pill--good':($pct>=40?'pill--accent':'pill--bad') ?>"><?= $pct ?>%</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

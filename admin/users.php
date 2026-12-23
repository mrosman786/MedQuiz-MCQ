<?php
require_once __DIR__ . '/../includes/auth.php';
$me = require_admin();

$q       = trim((string)($_GET['q'] ?? ''));
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset  = ($page - 1) * $perPage;

$where = '1=1';
$params = [];
if ($q !== '') {
    $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like; $params[] = $like;
}

// Toggle admin flag (POST).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $uid    = (int)($_POST['user_id'] ?? 0);
    if ($uid && $uid !== (int)$me['id']) {     // admin can't demote themselves here
        if ($action === 'promote') db_run('UPDATE users SET is_admin = 1 WHERE id = ?', [$uid]);
        elseif ($action === 'demote')  db_run('UPDATE users SET is_admin = 0 WHERE id = ?', [$uid]);
    }
    redirect('users.php' . ($q ? ('?q=' . urlencode($q)) : ''));
}

$total = (int)(db_one(
    "SELECT COUNT(*) AS c FROM users u WHERE $where", $params
)['c'] ?? 0);

$rows = db_all(
    "SELECT u.id, u.full_name, u.email, u.dob, u.is_admin, u.created_at, u.last_login_at,
            (SELECT COUNT(*)
                FROM attempts a
                WHERE a.user_id = u.id AND a.status='completed') AS attempts,
            (SELECT COALESCE(SUM(correct_count),0)
                FROM attempts a WHERE a.user_id = u.id AND a.status='completed') AS c_sum,
            (SELECT COALESCE(SUM(total_questions),0)
                FROM attempts a WHERE a.user_id = u.id AND a.status='completed') AS t_sum
     FROM users u
     WHERE $where
     ORDER BY u.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$pages = max(1, (int)ceil($total / $perPage));

$pageTitle = 'Admin · Students';
$activeNav = 'admin-users';
$assetBase = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="row row--between mb-3" style="align-items:flex-end;">
    <div>
        <span class="pill pill--brand">Admin</span>
        <h1 class="mt-2 mb-0">Students.</h1>
        <p class="muted mt-2 mb-0"><?= number_format($total) ?> total<?= $q !== '' ? ' matching "'.e($q).'"' : '' ?></p>
    </div>
</div>

<nav class="row mb-4" style="gap:8px;flex-wrap:wrap;">
    <a href="index.php" class="chip">Overview</a>
    <a href="users.php" class="chip is-on">Students</a>
    <a href="attempts.php" class="chip">Attempts</a>
</nav>

<form method="get" class="row mb-4" style="gap:10px;">
    <input class="input" type="search" name="q" placeholder="Search name or email…" value="<?= e($q) ?>" style="flex:1;max-width:420px;">
    <button class="btn btn--brand" type="submit">Search</button>
    <?php if ($q): ?><a href="users.php" class="btn btn--ghost">Clear</a><?php endif; ?>
</form>

<?php if (!$rows): ?>
    <div class="card empty">
        <h3 style="color:var(--ink-700);">No students found</h3>
        <p>Try a different search.</p>
    </div>
<?php else: ?>
    <div class="row-list">
        <?php foreach ($rows as $u):
            $acc = $u['t_sum'] > 0 ? round(($u['c_sum']/$u['t_sum'])*100) : 0;
        ?>
            <div class="row-item" style="gap:12px;">
                <span class="avatar" style="width:38px;height:38px;border-radius:50%;background:var(--ink-700);color:#fff;display:grid;place-items:center;font-weight:600;">
                    <?= e(strtoupper(mb_substr($u['full_name'], 0, 1))) ?>
                </span>
                <div class="row-item__main">
                    <div class="row-item__title">
                        <?= e($u['full_name']) ?>
                        <?php if ($u['is_admin']): ?>
                            <span class="pill pill--accent" style="margin-left:6px;font-size:.7rem;">Admin</span>
                        <?php endif; ?>
                    </div>
                    <div class="row-item__sub">
                        <?= e($u['email']) ?> ·
                        <?= number_format((int)$u['attempts']) ?> attempts ·
                        <?= $u['t_sum'] > 0 ? "$acc% acc" : 'no data' ?> ·
                        joined <?= e(date('j M Y', strtotime($u['created_at']))) ?>
                    </div>
                </div>
                <a href="user.php?id=<?= (int)$u['id'] ?>" class="btn btn--ghost btn--sm">View</a>
                <?php if ((int)$u['id'] !== (int)$me['id']): ?>
                    <form method="post" style="margin:0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <input type="hidden" name="action" value="<?= $u['is_admin'] ? 'demote' : 'promote' ?>">
                        <button class="btn btn--sm <?= $u['is_admin'] ? 'btn--ghost' : 'btn--brand' ?>" type="submit">
                            <?= $u['is_admin'] ? 'Demote' : 'Make admin' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
        <div class="row mt-6" style="justify-content:center;gap:6px;flex-wrap:wrap;">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a href="?page=<?= $p ?><?= $q !== '' ? '&q='.urlencode($q) : '' ?>" class="chip <?= $p===$page?'is-on':'' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

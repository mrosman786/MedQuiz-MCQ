<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$err = '';
$ok  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $dob  = trim((string)($_POST['dob'] ?? ''));
        if (mb_strlen($name) < 2) $err = 'Please enter your name.';
        elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) $err = 'Please enter your date of birth.';
        else {
            db_run('UPDATE users SET full_name = ?, dob = ? WHERE id = ?', [$name, $dob, (int)$user['id']]);
            $ok = 'Profile updated.';
            $user = db_one('SELECT id, full_name, email, dob, created_at FROM users WHERE id = ?', [(int)$user['id']]);
        }
    } elseif ($action === 'password') {
        $cur = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['new'] ?? '');
        $cf  = (string)($_POST['confirm'] ?? '');
        $row = db_one('SELECT password_hash FROM users WHERE id = ?', [(int)$user['id']]);
        if (!$row || !password_verify($cur, $row['password_hash'])) $err = 'Current password is incorrect.';
        elseif (strlen($new) < 8) $err = 'New password must be at least 8 characters.';
        elseif ($new !== $cf) $err = 'New passwords do not match.';
        else {
            db_run('UPDATE users SET password_hash = ? WHERE id = ?',
                [password_hash($new, PASSWORD_BCRYPT), (int)$user['id']]);
            $ok = 'Password updated.';
        }
    }
}

$pageTitle = 'Profile';
$activeNav = 'profile';
require __DIR__ . '/includes/header.php';
?>

<div class="row row--between mb-4" style="align-items:flex-end;">
    <div>
        <span class="pill pill--brand">Account</span>
        <h1 class="mt-2 mb-0">Profile.</h1>
    </div>
</div>

<?php if ($err): ?><div class="alert alert--error mb-3"><?= e($err) ?></div><?php endif; ?>
<?php if ($ok):  ?><div class="alert alert--success mb-3"><?= e($ok) ?></div><?php endif; ?>

<div class="grid grid-2">
    <section class="card">
        <h3>Your details</h3>
        <form method="post" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="field">
                <label for="full_name">Full name</label>
                <input class="input" id="full_name" name="full_name" required value="<?= e($user['full_name']) ?>">
            </div>
            <div class="field">
                <label>Email</label>
                <input class="input" type="email" value="<?= e($user['email']) ?>" disabled>
                <div class="field__hint">Email is locked — contact support to change it.</div>
            </div>
            <div class="field">
                <label for="dob">Date of birth</label>
                <input class="input" type="date" id="dob" name="dob" required value="<?= e($user['dob']) ?>">
            </div>
            <button type="submit" class="btn btn--brand">Save changes</button>
        </form>
    </section>

    <section class="card">
        <h3>Change password</h3>
        <form method="post" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <div class="field">
                <label for="current">Current password</label>
                <input class="input" type="password" id="current" name="current" required>
            </div>
            <div class="field">
                <label for="new">New password</label>
                <input class="input" type="password" id="new" name="new" minlength="8" required>
            </div>
            <div class="field">
                <label for="confirm">Confirm new password</label>
                <input class="input" type="password" id="confirm" name="confirm" minlength="8" required>
            </div>
            <button type="submit" class="btn btn--brand">Update password</button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

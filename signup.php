<?php
require_once __DIR__ . '/includes/auth.php';
require_guest();

$err = '';
$old = ['full_name' => '', 'email' => '', 'dob' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $old['email']     = strtolower(trim((string)($_POST['email'] ?? '')));
    $old['dob']       = trim((string)($_POST['dob'] ?? ''));
    $password         = (string)($_POST['password'] ?? '');
    $confirm          = (string)($_POST['password_confirm'] ?? '');

    if ($old['full_name'] === '' || mb_strlen($old['full_name']) < 2) {
        $err = 'Please enter your full name.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $err = 'That email address looks off.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['dob']) || !strtotime($old['dob'])) {
        $err = 'Please enter your date of birth.';
    } elseif (strlen($password) < 8) {
        $err = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $err = 'Passwords do not match.';
    } else {
        $exists = db_one('SELECT id FROM users WHERE email = ?', [$old['email']]);
        if ($exists) {
            $err = 'An account with that email already exists.';
        } else {
            db_run(
                'INSERT INTO users (full_name, email, password_hash, dob) VALUES (?,?,?,?)',
                [$old['full_name'], $old['email'], password_hash($password, PASSWORD_BCRYPT), $old['dob']]
            );
            $newId = (int)db()->lastInsertId();
            login_user($newId);
            $_SESSION['flash_success'] = 'Welcome aboard. Time to start practising.';
            redirect('dashboard.php');
        }
    }
}

$pageTitle = 'Create account';
$hideChrome = true;
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <div class="auth-card__brand">
        <span class="brand__mark">M</span>
        <span style="font-family:'Fraunces',serif;font-weight:600;font-size:1.18rem;">MedQuiz</span>
    </div>
    <h1>Create your account.</h1>
    <p class="muted">Track every attempt and own your weak topics.</p>

    <?php if ($err): ?><div class="alert alert--error mb-3"><?= e($err) ?></div><?php endif; ?>

    <form method="post" data-once>
        <?= csrf_field() ?>
        <div class="field">
            <label for="full_name">Full name</label>
            <input class="input" id="full_name" name="full_name" required maxlength="120" value="<?= e($old['full_name']) ?>">
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input class="input" type="email" id="email" name="email" autocomplete="email" required value="<?= e($old['email']) ?>">
        </div>
        <div class="field">
            <label for="dob">Date of birth</label>
            <input class="input" type="date" id="dob" name="dob" required value="<?= e($old['dob']) ?>">
            <div class="field__hint">Used together with your email to recover your password.</div>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input class="input" type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
        </div>
        <div class="field">
            <label for="password_confirm">Confirm password</label>
            <input class="input" type="password" id="password_confirm" name="password_confirm" minlength="8" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn--primary btn--block btn--lg">Create account</button>
    </form>

    <p class="muted center mt-4 mb-0" style="font-size:.92rem;">
        Already have an account? <a href="login.php">Sign in</a>
    </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

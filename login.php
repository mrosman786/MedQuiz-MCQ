<?php
require_once __DIR__ . '/includes/auth.php';
require_guest();

$err = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $emailVal = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($emailVal === '' || $password === '') {
        $err = 'Please enter your email and password.';
    } else {
        $user = db_one('SELECT id, password_hash FROM users WHERE email = ?', [strtolower($emailVal)]);
        if ($user && password_verify($password, $user['password_hash'])) {
            login_user((int)$user['id']);
            redirect('dashboard.php');
        }
        $err = 'Email or password is incorrect.';
    }
}

$pageTitle = 'Sign in';
$hideChrome = true;
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <div class="auth-card__brand">
        <span class="brand__mark">M</span>
        <span style="font-family:'Fraunces',serif;font-weight:600;font-size:1.18rem;">MedQuiz</span>
    </div>
    <h1>Welcome back.</h1>
    <p class="muted">Sign in to keep your practice streak going.</p>

    <?php if ($err): ?><div class="alert alert--error mb-3"><?= e($err) ?></div><?php endif; ?>

    <form method="post" data-once>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input class="input" type="email" id="email" name="email" autocomplete="email" required value="<?= e($emailVal) ?>">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
            <div class="field__hint"><a href="forgot.php">Forgot your password?</a></div>
        </div>
        <button type="submit" class="btn btn--primary btn--block btn--lg">Sign in</button>
    </form>

    <p class="muted center mt-4 mb-0" style="font-size:.92rem;">
        New here? <a href="signup.php">Create an account</a>
    </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

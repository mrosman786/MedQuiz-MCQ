<?php
require_once __DIR__ . '/includes/auth.php';
require_guest();

/**
 * Two-step password reset using email + DOB:
 *   step 1: enter email + DOB → if matches, mark verified in session
 *   step 2: enter new password (verified flag required)
 */

$err = '';
$step = isset($_SESSION['reset_uid']) ? 2 : 1;
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'verify') {
        $emailVal = strtolower(trim((string)($_POST['email'] ?? '')));
        $dob      = trim((string)($_POST['dob'] ?? ''));
        if (!filter_var($emailVal, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
            $err = 'Please fill in both fields correctly.';
        } else {
            $u = db_one('SELECT id, dob FROM users WHERE email = ?', [$emailVal]);
            if ($u && $u['dob'] === $dob) {
                $_SESSION['reset_uid']      = (int)$u['id'];
                $_SESSION['reset_expires']  = time() + 600;       // 10 minute window
                redirect('forgot.php');
            }
            $err = 'We could not match those details. Double-check the email and date of birth.';
        }
    } elseif ($action === 'reset') {
        if (empty($_SESSION['reset_uid']) || ($_SESSION['reset_expires'] ?? 0) < time()) {
            unset($_SESSION['reset_uid'], $_SESSION['reset_expires']);
            $err = 'Reset window expired. Please verify your details again.';
        } else {
            $pw = (string)($_POST['password'] ?? '');
            $cf = (string)($_POST['password_confirm'] ?? '');
            if (strlen($pw) < 8) $err = 'Password must be at least 8 characters.';
            elseif ($pw !== $cf) $err = 'Passwords do not match.';
            else {
                db_run(
                    'UPDATE users SET password_hash = ? WHERE id = ?',
                    [password_hash($pw, PASSWORD_BCRYPT), (int)$_SESSION['reset_uid']]
                );
                unset($_SESSION['reset_uid'], $_SESSION['reset_expires']);
                $_SESSION['flash_success'] = 'Password updated. You can sign in with your new password.';
                redirect('login.php');
            }
        }
        $step = isset($_SESSION['reset_uid']) ? 2 : 1;
    }
}

$pageTitle = 'Reset password';
$hideChrome = true;
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <div class="auth-card__brand">
        <span class="brand__mark">M</span>
        <span style="font-family:'Fraunces',serif;font-weight:600;font-size:1.18rem;">MedQuiz</span>
    </div>

    <?php if ($step === 1): ?>
        <h1>Reset your password.</h1>
        <p class="muted">Verify it's really you with your email and date of birth.</p>

        <?php if ($err): ?><div class="alert alert--error mb-3"><?= e($err) ?></div><?php endif; ?>

        <form method="post" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify">
            <div class="field">
                <label for="email">Email</label>
                <input class="input" type="email" id="email" name="email" required value="<?= e($emailVal) ?>">
            </div>
            <div class="field">
                <label for="dob">Date of birth</label>
                <input class="input" type="date" id="dob" name="dob" required>
            </div>
            <button type="submit" class="btn btn--primary btn--block btn--lg">Verify</button>
        </form>

        <p class="muted center mt-4 mb-0" style="font-size:.92rem;">
            Remembered it? <a href="login.php">Back to sign in</a>
        </p>

    <?php else: ?>
        <h1>Set a new password.</h1>
        <p class="muted">You're verified. Choose something memorable.</p>

        <?php if ($err): ?><div class="alert alert--error mb-3"><?= e($err) ?></div><?php endif; ?>

        <form method="post" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reset">
            <div class="field">
                <label for="password">New password</label>
                <input class="input" type="password" id="password" name="password" minlength="8" required>
            </div>
            <div class="field">
                <label for="password_confirm">Confirm password</label>
                <input class="input" type="password" id="password_confirm" name="password_confirm" minlength="8" required>
            </div>
            <button type="submit" class="btn btn--primary btn--block btn--lg">Update password</button>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

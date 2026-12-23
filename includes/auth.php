<?php
/**
 * Session bootstrap, CSRF, and authentication helpers.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    $cfg = require __DIR__ . '/config.php';
    session_name($cfg['app']['session']);
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 30,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function csrf_token(): string {
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

function csrf_check(): void {
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('CSRF token mismatch — please refresh the page and try again.');
    }
}

function current_user(): ?array {
    static $cached = null;
    if ($cached !== null) return $cached ?: null;

    $uid = $_SESSION['uid'] ?? null;
    if (!$uid) { $cached = false; return null; }

    $row = db_one('SELECT id, full_name, email, dob, is_admin, created_at FROM users WHERE id = ?', [$uid]);
    $cached = $row ?: false;
    return $row ?: null;
}

function require_admin(): array {
    $u = require_login();
    if (empty($u['is_admin'])) {
        http_response_code(403);
        $_SESSION['flash_error'] = 'Admin access required.';
        redirect('dashboard.php');
    }
    return $u;
}

function require_login(): array {
    $u = current_user();
    if (!$u) {
        $_SESSION['flash_error'] = 'Please sign in to continue.';
        header('Location: login.php');
        exit;
    }
    return $u;
}

function require_guest(): void {
    if (current_user()) {
        header('Location: dashboard.php');
        exit;
    }
}

function login_user(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = $userId;
    db_run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$userId]);
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function flash_pop(string $key): ?string {
    if (!isset($_SESSION[$key])) return null;
    $v = $_SESSION[$key];
    unset($_SESSION[$key]);
    return is_string($v) ? $v : null;
}

function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): void {
    header("Location: $to");
    exit;
}

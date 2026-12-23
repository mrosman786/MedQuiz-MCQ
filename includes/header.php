<?php
/** Shared layout top. */
require_once __DIR__ . '/auth.php';
$cfg = require __DIR__ . '/config.php';

$pageTitle  = $pageTitle  ?? $cfg['app']['name'];
$activeNav  = $activeNav  ?? '';
$bodyClass  = $bodyClass  ?? '';
$assetBase  = $assetBase  ?? '';   // admin/ pages set this to '../'
$user       = current_user();

$flashError   = flash_pop('flash_error');
$flashSuccess = flash_pop('flash_success');
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0F4C5C">
    <title><?= e($pageTitle) ?> — <?= e($cfg['app']['name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e($assetBase) ?>assets/css/app.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230F4C5C'/%3E%3Ctext x='32' y='44' text-anchor='middle' font-family='Georgia,serif' font-size='38' font-weight='700' fill='%23F5B547'%3EM%3C/text%3E%3C/svg%3E">
</head>
<body class="<?= e($bodyClass) ?>">

<?php if ($user && !($hideChrome ?? false)): ?>
<header class="appbar">
    <div class="appbar__inner">
        <a href="<?= e($assetBase) ?>dashboard.php" class="brand" aria-label="<?= e($cfg['app']['name']) ?>">
            <span class="brand__mark">M</span>
            <span><?= e($cfg['app']['name']) ?></span>
        </a>
        <nav class="appbar__nav" aria-label="Primary">
            <a href="<?= e($assetBase) ?>dashboard.php" class="<?= $activeNav==='home'?'active':'' ?>">Home</a>
            <a href="<?= e($assetBase) ?>start.php" class="<?= $activeNav==='practice'?'active':'' ?>">Practice</a>
            <a href="<?= e($assetBase) ?>history.php" class="<?= $activeNav==='history'?'active':'' ?>">History</a>
            <a href="<?= e($assetBase) ?>profile.php" class="<?= $activeNav==='profile'?'active':'' ?>">Profile</a>
            <?php if (!empty($user['is_admin'])): ?>
                <a href="<?= e($assetBase) ?>admin/index.php" class="<?= str_starts_with((string)$activeNav,'admin')?'active':'' ?>" style="color:var(--accent);">Admin</a>
            <?php endif; ?>
        </nav>
        <div class="appbar__user">
            <span class="avatar"><?= e(strtoupper(mb_substr($user['full_name'] ?: 'U', 0, 1))) ?></span>
            <span class="hide-mobile"><?= e(explode(' ', $user['full_name'])[0]) ?></span>
            <a href="<?= e($assetBase) ?>logout.php" class="muted" style="margin-left:6px;font-size:.82rem;">Sign out</a>
        </div>
    </div>
</header>
<?php endif; ?>

<main class="shell">
    <?php if ($flashError): ?>
        <div class="alert alert--error mb-3"><?= e($flashError) ?></div>
    <?php endif; ?>
    <?php if ($flashSuccess): ?>
        <div class="alert alert--success mb-3"><?= e($flashSuccess) ?></div>
    <?php endif; ?>

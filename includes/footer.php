</main>

<?php if ($user && !($hideChrome ?? false)): ?>
<nav class="tabbar" aria-label="Primary mobile">
    <a href="<?= e($assetBase) ?>dashboard.php" class="<?= $activeNav==='home'?'active':'' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11.5L12 4l9 7.5"/><path d="M5 10v9a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1v-9"/></svg>
        Home
    </a>
    <a href="<?= e($assetBase) ?>start.php" class="<?= $activeNav==='practice'?'active':'' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M10 8l6 4-6 4z" fill="currentColor" stroke="none"/></svg>
        Practice
    </a>
    <a href="<?= e($assetBase) ?>history.php" class="<?= $activeNav==='history'?'active':'' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 7v5l3 2"/></svg>
        History
    </a>
    <?php if (!empty($user['is_admin'])): ?>
    <a href="<?= e($assetBase) ?>admin/index.php" class="<?= str_starts_with((string)$activeNav,'admin')?'active':'' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6l8-4z"/></svg>
        Admin
    </a>
    <?php else: ?>
    <a href="<?= e($assetBase) ?>profile.php" class="<?= $activeNav==='profile'?'active':'' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-6 8-6s6.5 2 8 6"/></svg>
        Profile
    </a>
    <?php endif; ?>
</nav>
<?php endif; ?>

<footer class="foot">
    &copy; <?= date('Y') ?> <?= e($cfg['app']['name']) ?> · Built for FCPS-I aspirants
</footer>

<script src="<?= e($assetBase) ?>assets/js/app.js"></script>
</body>
</html>
